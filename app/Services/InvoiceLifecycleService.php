<?php
// app/Services/InvoiceLifecycleService.php
namespace App\Services;

use App\Enums\InvoiceEventType;
use App\Enums\InvoiceStatus;
use App\Exceptions\ConflictException;
use App\Models\Invoice;
use App\Models\InvoiceAdjustment;
use App\Models\InvoiceEvent;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceLifecycleService
{
    public function __construct(private InvoiceBalance $balances) {}

    public function adjust(Invoice $invoice, int $amountMinor, string $reason, User $by): InvoiceAdjustment
    {
        if ($amountMinor === 0) {
            throw new InvalidArgumentException('An adjustment cannot be zero.');
        }

        return DB::transaction(function () use ($invoice, $amountMinor, $reason, $by) {
            $locked = $this->lock($invoice);
            $state  = $this->balances->for($locked);

            if (! in_array($state['status'], [InvoiceStatus::Unpaid, InvoiceStatus::PartiallyPaid], true)) {
                throw new ConflictException(
                    "An invoice that is {$state['status']->value} cannot be adjusted.",
                    'invoice_not_adjustable',
                );
            }

            if ($state['total'] + $amountMinor <= 0) {
                throw new ConflictException(
                    'An adjustment cannot bring the invoice total to zero or below. Cancel the invoice instead.',
                    'adjustment_zero_total',
                );
            }

            if ($state['balance'] + $amountMinor < 0) {
                throw new ConflictException('The adjustment would leave the invoice overpaid.', 'adjustment_overpays');
            }

            return InvoiceAdjustment::create([
                'invoice_id'   => $locked->id,
                'amount_minor' => $amountMinor,
                'reason'       => $reason,
                'user_id'      => $by->id,
            ]);
        });
    }

    public function cancel(Invoice $invoice, string $reason, User $by): InvoiceEvent
    {
        return DB::transaction(function () use ($invoice, $reason, $by) {
            $locked = $this->lock($invoice);
            $state  = $this->balances->for($locked);

            $this->assertStillOpen($state['status']);

            if ($state['paid'] > 0) {
                throw new ConflictException(
                    'An invoice with payments cannot be cancelled.',
                    'invoice_has_payments',
                );
            }

            return $this->record($locked, InvoiceEventType::Cancelled, $reason, $by);
        });
    }

    public function void(Invoice $invoice, string $reason, User $by): InvoiceEvent
    {
        return DB::transaction(function () use ($invoice, $reason, $by) {
            $locked = $this->lock($invoice);
            $state  = $this->balances->for($locked);

            $this->assertStillOpen($state['status']);

            if ($state['paid'] - $state['refunded'] !== 0) {
                throw new ConflictException(
                    'Refund the money paid on this invoice before voiding it.',
                    'invoice_has_money_held',
                );
            }

            if (Membership::where('invoice_id', $locked->id)->exists()) {
                throw new ConflictException(
                    'An invoice that created a membership cannot be voided.',
                    'invoice_has_membership',
                );
            }

            return $this->record($locked, InvoiceEventType::Void, $reason, $by);
        });
    }

    private function lock(Invoice $invoice): Invoice
    {
        return Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
    }

    private function assertStillOpen(InvoiceStatus $status): void
    {
        if (in_array($status, [InvoiceStatus::Cancelled, InvoiceStatus::Void], true)) {
            throw new ConflictException('This invoice is already closed.', 'invoice_already_closed');
        }
    }

    private function record(Invoice $invoice, InvoiceEventType $type, string $reason, User $by): InvoiceEvent
    {
        return InvoiceEvent::create([
            'invoice_id' => $invoice->id,
            'type'       => $type,
            'reason'     => $reason,
            'user_id'    => $by->id,
        ]);
    }
}
