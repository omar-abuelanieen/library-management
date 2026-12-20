<?php

namespace App\Services;

use App\Enums\MoneyEntryType;
use App\Enums\PaymentOutcome;
use App\Models\CashSession;
use App\Models\Invoice;
use App\Models\MoneyLedgerEntry;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Payments\PaymentGatewayManager;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

final class RefundService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function refund(Payment $payment, int $amountMinor, User $actor, string $reason, string $idempotencyKey): Refund
    {
        if ($amountMinor <= 0) {
            throw new DomainException('Refund amount must be positive.');
        }

        try {
            return DB::transaction(function () use ($payment, $amountMinor, $actor, $reason, $idempotencyKey) {
                // نفس ترتيب القفل في PaymentService: الفاتورة الأول
                Invoice::query()->whereKey($payment->invoice_id)->lockForUpdate()->firstOrFail();
                $payment = Payment::findOrFail($payment->id);

                if ($existing = $this->findByKey($actor, $idempotencyKey)) {
                    if ($existing->payment_id !== $payment->id || $existing->amount_minor !== $amountMinor) {
                        throw new DomainException('This idempotency key was already used for a different request.');
                    }

                    return $existing;
                }

                $this->assertRefundable($payment, $amountMinor);

                $session = $payment->method->touchesDrawer() ? $this->lockOpenSession($actor) : null;

                // ASSUMPTION: اسم الـ method وشكل النتيجة زي charge()
                $result = $this->gateways->for($payment->method)->refund($payment, $amountMinor);

                if ($result->outcome === PaymentOutcome::Pending) {
                    throw new DomainException('Asynchronous refunds are not supported yet.');
                }

                $refund = Refund::create([
                    'payment_id'        => $payment->id,
                    'amount_minor'      => $amountMinor,
                    'outcome'           => $result->outcome,
                    'reason'            => $reason,
                    'gateway_reference' => $result->reference,
                    'cash_session_id'   => $session?->id,
                    'user_id'           => $actor->id,
                    'idempotency_key'   => $idempotencyKey,
                ]);

                if ($result->outcome === PaymentOutcome::Succeeded) {
                    MoneyLedgerEntry::create([
                        'type'            => MoneyEntryType::RefundIssued, // ASSUMPTION
                        'method'          => $payment->method,
                        'amount_minor'    => $amountMinor,
                        'invoice_id'      => $payment->invoice_id,
                        'payment_id'      => $payment->id,
                        // 'refund_id'    => $refund->id,  // فعّلها لو العمود موجود
                        'cash_session_id' => $session?->id,
                        'user_id'         => $actor->id,
                    ]);
                }

                return $refund;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->findByKey($actor, $idempotencyKey)
                ?? throw new DomainException('Duplicate request.');
        }
    }

    private function assertRefundable(Payment $payment, int $amountMinor): void
    {
        $succeeded = $payment->attempts()
            ->where('outcome', PaymentOutcome::Succeeded->value)
            ->exists();

        if (! $succeeded) {
            throw new DomainException('Only a succeeded payment can be refunded.');
        }

        $alreadyRefunded = (int) Refund::where('payment_id', $payment->id)
            ->where('outcome', PaymentOutcome::Succeeded->value)
            ->sum('amount_minor');

        $refundable = $payment->amount_minor - $alreadyRefunded;

        if ($amountMinor > $refundable) {
            throw new DomainException("Amount exceeds the refundable balance ({$refundable}).");
        }
    }

    private function findByKey(User $actor, string $key): ?Refund
    {
        return Refund::where('user_id', $actor->id)->where('idempotency_key', $key)->first();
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
}
