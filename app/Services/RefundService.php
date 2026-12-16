<?php
// app/Services/RefundService.php
namespace App\Services;

use App\Enums\PaymentOutcome;
use App\Events\RefundIssued;
use App\Models\CashSession;
use App\Models\MoneyLedgerEntry;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Payments\PaymentGatewayManager;
use App\Enums\MoneyEntryType;
use DomainException;
use Illuminate\Support\Facades\DB;

final class RefundService
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    public function refund(Payment $payment, int $amountMinor, string $reason, User $actor): Refund
    {
        if ($amountMinor <= 0) {
            throw new DomainException('Refund amount must be positive.');
        }
        if (trim($reason) === '') {
            throw new DomainException('A refund reason is required.');
        }

        return DB::transaction(function () use ($payment, $amountMinor, $reason, $actor) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            $succeeded = $locked->attempts()
                ->where('outcome', PaymentOutcome::Succeeded->value)
                ->exists();

            if (! $succeeded) {
                throw new DomainException('Only a successful payment can be refunded.');
            }

            $alreadyRefunded = (int) $locked->refunds()
                ->where('outcome', PaymentOutcome::Succeeded->value)
                ->sum('amount_minor');

            $refundable = $locked->amount_minor - $alreadyRefunded;

            if ($amountMinor > $refundable) {
                throw new DomainException("Refund exceeds what this payment can return ({$refundable}).");
            }

            $session = $locked->method->touchesDrawer() ? $this->lockOpenSession($actor) : null;

            $result = $this->gateways->for($locked->method)->refund($locked, $amountMinor);

            $refund = Refund::create([
                'payment_id'        => $locked->id,
                'amount_minor'      => $amountMinor,
                'outcome'           => $result->outcome,
                'reason'            => $reason,
                'gateway_reference' => $result->reference,
                'cash_session_id'   => $session?->id,
                'user_id'           => $actor->id,
            ]);

            if ($result->isSucceeded()) {
                MoneyLedgerEntry::create([
                    'type'            => MoneyEntryType::RefundIssued,
                    'method'          => $locked->method,
                    'amount_minor'    => -$amountMinor,
                    'invoice_id'      => $locked->invoice_id,
                    'payment_id'      => $locked->id,
                    'refund_id'       => $refund->id,
                    'cash_session_id' => $session?->id,
                    'user_id'         => $actor->id,
                ]);

                DB::afterCommit(fn () => RefundIssued::dispatch($refund));
            }
            return $refund;
        });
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
