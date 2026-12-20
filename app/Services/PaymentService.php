<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\MoneyEntryType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentOutcome;
use App\Events\PaymentReceived;
use App\Models\CashSession;
use App\Models\Invoice;
use App\Models\MoneyLedgerEntry;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Payments\PaymentGatewayManager;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class PaymentService
{
    public const UNAPPLIED = 'unapplied';

    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly InvoiceBalance $balances,
    ) {}

    /* ---------- نقطة الدخول للـ endpoints ---------- */

    public function start(Invoice $invoice, int $amountMinor, PaymentMethod $method, User $actor, string $idempotencyKey): Payment
    {
        if ($amountMinor <= 0) {
            throw new DomainException('Amount must be positive.');
        }

        try {
            if ($method === PaymentMethod::Card) {
                return $this->startOnline($invoice, $amountMinor, $actor, $idempotencyKey);
            }

            $attempt = $this->pay($invoice, $amountMinor, $method, $actor, $idempotencyKey);

            return Payment::findOrFail($attempt->payment_id);
        } catch (UniqueConstraintViolationException) {
            // طلبين بنفس المفتاح في نفس اللحظة: التاني يرجّع نفس الدفعة
            return $this->findByKey($actor, $idempotencyKey)
                ?? throw new DomainException('Duplicate request.');
        }
    }

    /* ---------- الكاش (متزامن) ---------- */

    public function pay(Invoice $invoice, int $amountMinor, PaymentMethod $method, User $actor, ?string $idempotencyKey = null): PaymentAttempt
    {
        if ($method === PaymentMethod::Points) {
            throw new DomainException('Points payments are not supported yet.');
        }
        if ($amountMinor <= 0) {
            throw new DomainException('Amount must be positive.');
        }

        return DB::transaction(function () use ($invoice, $amountMinor, $method, $actor, $idempotencyKey) {
            $locked = $this->lockInvoice($invoice->id);

            if ($idempotencyKey && $existing = $this->findByKey($actor, $idempotencyKey)) {
                $this->assertSameRequest($existing, $locked, $amountMinor, $method);

                return $existing->attempts()->latest('id')->firstOrFail();
            }

            $this->assertCanPay($locked, $amountMinor);

            $session = $method->touchesDrawer() ? $this->lockOpenSession($actor) : null;
$payment = Payment::create([
    'invoice_id'      => $locked->id,
    'method'          => $method,
    'gateway'         => $this->gatewayName($method),
    'amount_minor'    => $amountMinor,
    'user_id'         => $actor->id,
    'idempotency_key' => $idempotencyKey,
]);

            return $this->recordAttempt($payment, $session, $actor);
        });
    }

    public function retry(Payment $payment, User $actor): PaymentAttempt
    {
        return DB::transaction(function () use ($payment, $actor) {
            $invoice = $this->lockInvoice($payment->invoice_id);
            $payment = Payment::findOrFail($payment->id);

            $alreadySucceeded = $payment->attempts()
                ->where('outcome', PaymentOutcome::Succeeded->value)
                ->exists();

            if ($alreadySucceeded) {
                throw new DomainException('This payment has already succeeded.');
            }

            $this->assertCanPay($invoice, $payment->amount_minor);

            $session = $payment->method->touchesDrawer() ? $this->lockOpenSession($actor) : null;

            return $this->recordAttempt($payment, $session, $actor);
        });
    }

    /* ---------- الأونلاين (pending ثم webhook) ---------- */

    private function startOnline(Invoice $invoice, int $amountMinor, User $actor, string $key): Payment
    {
        // Transaction قصيرة: قفل الفاتورة + حجز المبلغ. مفيش نداء HTTP جواها.
        [$payment, $intent] = DB::transaction(function () use ($invoice, $amountMinor, $actor, $key) {
            $locked = $this->lockInvoice($invoice->id);

            if ($existing = $this->findByKey($actor, $key)) {
                $this->assertSameRequest($existing, $locked, $amountMinor, PaymentMethod::Card);

                return [$existing, null];
            }

            $this->assertCanPay($locked, $amountMinor);

         $payment = Payment::create([
    'invoice_id'      => $locked->id,
    'method'          => PaymentMethod::Card,
    'gateway'         => $this->gatewayName(PaymentMethod::Card),
    'amount_minor'    => $amountMinor,
    'user_id'         => $actor->id,
    'idempotency_key' => $key,
]);

            return [$payment, $this->newIntent($payment, $actor)];
        });

        if ($intent) {
            $this->dispatchCharge($payment, $intent);
        }

        return $payment->load('intents');
    }

    public function retryOnline(Payment $payment, User $actor): Payment
    {
        $intent = DB::transaction(function () use ($payment, $actor) {
            $invoice = $this->lockInvoice($payment->invoice_id);
            $fresh = Payment::findOrFail($payment->id);

            if ($fresh->method !== PaymentMethod::Card) {
                throw new DomainException('Only online payments can be retried this way.');
            }
            if ($fresh->attempts()->where('outcome', PaymentOutcome::Succeeded->value)->exists()) {
                throw new DomainException('This payment has already succeeded.');
            }
            if ($fresh->intents()->where('status', PaymentOutcome::Pending->value)
                ->where('expires_at', '>', now())->exists()) {
                throw new DomainException('This payment still has a pending attempt.');
            }

            $this->assertCanPay($invoice, $fresh->amount_minor);

            return $this->newIntent($fresh, $actor);
        });

        $fresh = Payment::findOrFail($payment->id);
        $this->dispatchCharge($fresh, $intent);

        return $fresh->load('intents');
    }

    /**
     * الحسم النهائي لمحاولة أونلاين. بيتنادى من الـ webhook ومن الـ command المجدول.
     * آمن لو اتنادى أكتر من مرة أو بأي ترتيب.
     */
    public function resolveIntent(int $intentId, PaymentOutcome $outcome, ?string $gatewayRef = null, ?string $failureReason = null): PaymentIntent
    {
        return DB::transaction(function () use ($intentId, $outcome, $gatewayRef, $failureReason) {
            // نفس ترتيب القفل: الفاتورة الأول ثم المحاولة
            $probe = PaymentIntent::findOrFail($intentId);
            $payment = Payment::findOrFail($probe->payment_id);
            $invoice = $this->lockInvoice($payment->invoice_id);
            $intent = PaymentIntent::whereKey($intentId)->lockForUpdate()->firstOrFail();

            if ($intent->status !== PaymentOutcome::Pending->value) {
                // الاستثناء الوحيد: نجاح متأخر بعد فشل متسجل. أي حاجة تانية متتغيّرش
                // (فشل متأخر مبيلغيش نجاح، ونفس الـ webhook مرتين مبيعملش حاجة).
                $lateSuccess = $intent->status === PaymentOutcome::Failed->value
                    && $outcome === PaymentOutcome::Succeeded;

                if (! $lateSuccess) {
                    return $intent;
                }
            }

            if ($outcome === PaymentOutcome::Succeeded) {
                return $this->applySuccess($intent, $payment, $invoice, $gatewayRef);
            }

            $attempt = PaymentAttempt::create([
                'payment_id'        => $payment->id,
                'outcome'           => PaymentOutcome::Failed,
                'gateway_reference' => $gatewayRef,
                'failure_reason'    => $failureReason,
                'user_id'           => $intent->user_id,
            ]);

            $intent->update([
                'status'             => PaymentOutcome::Failed->value,
                'gateway_reference'  => $gatewayRef ?? $intent->gateway_reference,
                'failure_reason'     => $failureReason,
                'payment_attempt_id' => $attempt->id,
                'resolved_at'        => now(),
            ]);

            return $intent;
        });
    }

    private function applySuccess(PaymentIntent $intent, Payment $payment, Invoice $invoice, ?string $gatewayRef): PaymentIntent
    {
        $alreadyPaid = $payment->attempts()
            ->where('outcome', PaymentOutcome::Succeeded->value)
            ->exists();

        $balance = $this->balances->for($invoice)['balance'];

        $payable = ! $alreadyPaid
            && ! in_array($invoice->status, [InvoiceStatus::Cancelled, InvoiceStatus::Void], true)
            && $payment->amount_minor <= $balance;

        if (! $payable) {
            // فلوس وصلت ومينفعش تتطبق: منسجلهاش في الـ ledger، ونعلّمها للمراجعة والاسترداد
            $intent->update([
                'status'            => self::UNAPPLIED,
                'gateway_reference' => $gatewayRef ?? $intent->gateway_reference,
                'failure_reason'    => 'Money received but could not be applied to the invoice.',
                'resolved_at'       => now(),
            ]);

            Log::critical('Unapplied online payment', [
                'intent_id' => $intent->id, 'payment_id' => $payment->id, 'gateway_reference' => $gatewayRef,
            ]);

            return $intent;
        }

        $attempt = PaymentAttempt::create([
            'payment_id'        => $payment->id,
            'outcome'           => PaymentOutcome::Succeeded,
            'gateway_reference' => $gatewayRef,
            'cash_session_id'   => null,
            'user_id'           => $intent->user_id,
        ]);

        MoneyLedgerEntry::create([
            'type'               => MoneyEntryType::PaymentReceived,
            'method'             => $payment->method,
            'amount_minor'       => $payment->amount_minor,
            'invoice_id'         => $payment->invoice_id,
            'payment_id'         => $payment->id,
            'payment_attempt_id' => $attempt->id,
            'cash_session_id'    => null,
            'user_id'            => $intent->user_id,
        ]);

        $intent->update([
            'status'             => PaymentOutcome::Succeeded->value,
            'gateway_reference'  => $gatewayRef ?? $intent->gateway_reference,
            'failure_reason'     => null,
            'payment_attempt_id' => $attempt->id,
            'resolved_at'        => now(),
        ]);

        DB::afterCommit(fn () => PaymentReceived::dispatch($attempt));

        return $intent;
    }

    private function newIntent(Payment $payment, User $actor): PaymentIntent
    {
        return PaymentIntent::create([
            'payment_id' => $payment->id,
            'reference'  => (string) Str::uuid(),
            'status'     => PaymentOutcome::Pending->value,
            'user_id'    => $actor->id,
            'expires_at' => now()->addMinutes((int) config('paymob.intent_ttl_minutes', 60)),
        ]);
    }

    private function dispatchCharge(Payment $payment, PaymentIntent $intent): void
    {
        try {
            $result = $this->gateways->for($payment->method)->charge($payment, $intent->reference);
        } catch (\Throwable $e) {
            // مش عارفين Paymob استلم ولا لأ: المحاولة تفضل pending والـ command المجدول يحسمها
            report($e);

            return;
        }

        if ($result->outcome === PaymentOutcome::Pending) {
            $intent->update([
                'checkout_url'      => data_get($result, 'checkoutUrl', data_get($result, 'checkout_url')),
                'gateway_reference' => $result->reference,
            ]);

            return;
        }

        $this->resolveIntent($intent->id, $result->outcome, $result->reference, $result->failureReason);
    }

    /* ---------- أدوات مشتركة ---------- */

    private function findByKey(User $actor, string $key): ?Payment
    {
        return Payment::where('user_id', $actor->id)->where('idempotency_key', $key)->first();
    }

    private function assertSameRequest(Payment $existing, Invoice $invoice, int $amountMinor, PaymentMethod $method): void
    {
        if ($existing->invoice_id !== $invoice->id
            || $existing->amount_minor !== $amountMinor
            || $existing->method !== $method) {
            throw new DomainException('This idempotency key was already used for a different request.');
        }
    }

    private function lockInvoice(int $invoiceId): Invoice
    {
        return Invoice::query()->whereKey($invoiceId)->lockForUpdate()->firstOrFail();
    }

    private function lockOpenSession(User $actor): CashSession
    {
        return CashSession::query()
            ->where('user_id', $actor->id)
            ->whereNull('closed_at')
            ->lockForUpdate()
            ->first()
            ?? throw new DomainException('Open a cash session first.');
    }

    /** المبالغ المحجوزة لمحاولات أونلاين لسه pending ومخلصتش مدتها */
    private function reservedOnline(Invoice $invoice): int
    {
        return (int) PaymentIntent::query()
            ->join('payments', 'payments.id', '=', 'payment_intents.payment_id')
            ->where('payments.invoice_id', $invoice->id)
            ->where('payment_intents.status', PaymentOutcome::Pending->value)
            ->where('payment_intents.expires_at', '>', now())
            ->sum('payments.amount_minor');
    }

    private function assertCanPay(Invoice $invoice, int $amountMinor): void
    {
        if (in_array($invoice->status, [InvoiceStatus::Cancelled, InvoiceStatus::Void], true)) {
            throw new DomainException('This invoice cannot be paid.');
        }

    $available = $this->availableFor($invoice);
        if ($amountMinor > $available) {
            throw new DomainException("Amount exceeds the available invoice balance ({$available}).");
        }
    }
    public function availableFor(Invoice $invoice): int
{
    return max(0, $this->balances->for($invoice)['balance'] - $this->reservedOnline($invoice));
}

    private function recordAttempt(Payment $payment, ?CashSession $session, User $actor): PaymentAttempt
    {
$result = $this->gateways->for($payment->method)->charge($payment, (string) \Illuminate\Support\Str::uuid());
        $attempt = PaymentAttempt::create([
            'payment_id'        => $payment->id,
            'outcome'           => $result->outcome,
            'gateway_reference' => $result->reference,
            'failure_reason'    => $result->failureReason,
            'cash_session_id'   => $session?->id,
            'user_id'           => $actor->id,
        ]);

        if ($result->isSucceeded()) {
            MoneyLedgerEntry::create([
                'type'               => MoneyEntryType::PaymentReceived,
                'method'             => $payment->method,
                'amount_minor'       => $payment->amount_minor,
                'invoice_id'         => $payment->invoice_id,
                'payment_id'         => $payment->id,
                'payment_attempt_id' => $attempt->id,
                'cash_session_id'    => $session?->id,
                'user_id'            => $actor->id,
            ]);
            DB::afterCommit(fn () => PaymentReceived::dispatch($attempt));
        }

        return $attempt;
    }
    private function gatewayName(PaymentMethod $method): string
{
    return $method === PaymentMethod::Cash
        ? 'cash'
        : (string) config('payments.card_gateway', 'fake');
}
}
