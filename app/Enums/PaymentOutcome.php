<?php
namespace App\Enums;

use Illuminate\Support\Facades\DB;

enum PaymentOutcome: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}

$paid = DB::table('payments AS p')
    ->join('payment_attempt_results AS r', 'r.payment_id', '=', 'p.id')
    ->where('r.outcome', PaymentOutcome::Succeeded->value)
    ->whereIn('p.invoice_id', $ids ?? [])
    ->groupBy('p.invoice_id')
    ->selectRaw('p.invoice_id, SUM(p.amount_minor) AS total')
    ->pluck('total', 'invoice_id');

$refunded = DB::table('refunds AS f')
    ->join('refund_results AS rr', 'rr.refund_id', '=', 'f.id')
    ->join('payments AS p', 'p.id', '=', 'f.payment_id')
    ->where('rr.outcome', PaymentOutcome::Succeeded->value)
    ->whereIn('p.invoice_id', $ids ?? [])
    ->groupBy('p.invoice_id')
    ->selectRaw('p.invoice_id, SUM(f.amount_minor) AS total')
    ->pluck('total', 'invoice_id');
