<?php
namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentOutcome;
use App\Events\PaymentReceived;
use App\Models\CashSession;
use App\Models\Invoice;
use App\Models\MoneyLedgerEntry;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\User;
use App\Services\InvoiceBalance;
use App\Payments\PaymentGatewayManager;
use App\Enums\MoneyEntryType;


use DomainException;
use Illuminate\Support\Facades\DB;

final class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly InvoiceBalance $balances,
    ) {}

    public function pay(Invoice $invoice, int $amountMinor, PaymentMethod $method, User $actor): PaymentAttempt
    {
        if ($method === PaymentMethod::Points) {
            throw new DomainException('Points payments are not supported yet.');
        }
        if ($amountMinor <= 0) {
            throw new DomainException('Amount must be positive.');
        }

        return DB::transaction(function () use ($invoice, $amountMinor, $method, $actor) {
            $locked = $this->lockInvoice($invoice->id);
            $this->assertCanPay($locked, $amountMinor);

            $session = $method->touchesDrawer() ? $this->lockOpenSession($actor) : null;

            $payment = Payment::create([
                'invoice_id'   => $locked->id,
                'method'       => $method,
                'amount_minor' => $amountMinor,
                'user_id'      => $actor->id,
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

    private function assertCanPay(Invoice $invoice, int $amountMinor): void
    {
        if (in_array($invoice->status, [InvoiceStatus::Cancelled, InvoiceStatus::Void], true)) {
            throw new DomainException('This invoice cannot be paid.');
        }

$balance = $this->balances->for($invoice)['balance'];
        if ($amountMinor > $balance) {
            throw new DomainException("Amount exceeds the invoice balance ({$balance}).");
        }
    }

    private function recordAttempt(Payment $payment, ?CashSession $session, User $actor): PaymentAttempt
    {
        $result = $this->gateways->for($payment->method)->charge($payment);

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
}
