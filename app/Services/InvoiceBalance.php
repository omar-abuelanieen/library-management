<?php
// app/Services/InvoiceBalance.php
namespace App\Services;

use App\Enums\InvoiceEventType;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\InvoiceEvent;
use Illuminate\Support\Facades\DB;

class InvoiceBalance
{
    /** @return array{total: int, paid: int, refunded: int, balance: int, status: InvoiceStatus} */
    public function for(Invoice $invoice): array
    {
        return $this->forMany([$invoice->id])[$invoice->id];
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, array{total: int, paid: int, refunded: int, balance: int, status: InvoiceStatus}>
     */
    public function forMany(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $lines = DB::table('invoice_lines')
            ->whereIn('invoice_id', $ids)
            ->groupBy('invoice_id')
            ->selectRaw('invoice_id, SUM(amount_minor) AS total')
            ->pluck('total', 'invoice_id');

        $adjustments = DB::table('invoice_adjustments')
            ->whereIn('invoice_id', $ids)
            ->groupBy('invoice_id')
            ->selectRaw('invoice_id, SUM(amount_minor) AS total')
            ->pluck('total', 'invoice_id');

        $paid = DB::table('payments AS p')
            ->join('payment_attempts AS a', 'a.payment_id', '=', 'p.id')
            ->where('a.outcome', 'succeeded')
            ->whereIn('p.invoice_id', $ids)
            ->groupBy('p.invoice_id')
            ->selectRaw('p.invoice_id, SUM(p.amount_minor) AS total')
            ->pluck('total', 'invoice_id');

        $refunded = DB::table('refunds AS r')
            ->join('payments AS p', 'p.id', '=', 'r.payment_id')
            ->where('r.outcome', 'succeeded')
            ->whereIn('p.invoice_id', $ids)
            ->groupBy('p.invoice_id')
            ->selectRaw('p.invoice_id, SUM(r.amount_minor) AS total')
            ->pluck('total', 'invoice_id');

        $events = InvoiceEvent::whereIn('invoice_id', $ids)->get()->keyBy('invoice_id');

        $result = [];

        foreach ($ids as $id) {
            $total    = (int) ($lines[$id] ?? 0) + (int) ($adjustments[$id] ?? 0);
            $paidSum  = (int) ($paid[$id] ?? 0);
            $refSum   = (int) ($refunded[$id] ?? 0);
            $balance  = $total - $paidSum + $refSum;

            $result[$id] = [
                'total'    => $total,
                'paid'     => $paidSum,
                'refunded' => $refSum,
                'balance'  => $balance,
                'status'   => $this->status($events[$id]->type ?? null, $balance, $paidSum - $refSum),
            ];
        }

        return $result;
    }

    private function status(?InvoiceEventType $event, int $balance, int $netPaid): InvoiceStatus
    {
        return match (true) {
            $event === InvoiceEventType::Cancelled => InvoiceStatus::Cancelled,
            $event === InvoiceEventType::Void      => InvoiceStatus::Void,
            $balance=== 0                         => InvoiceStatus::Paid,
            $netPaid > 0                           => InvoiceStatus::PartiallyPaid,
            default                                => InvoiceStatus::Unpaid,
        };
    }
}
