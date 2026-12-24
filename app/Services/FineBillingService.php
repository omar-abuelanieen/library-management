<?php

namespace App\Services;

use App\Models\Fine;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class FineBillingService
{
    public function __construct(private readonly InvoiceService $invoices) {}

    /** يفوتر كل غرامات العضو اللي لسه مفوترة ومش ملغية، في فاتورة واحدة. null لو مفيش. */
    public function invoiceOutstanding(User $member, User $by): ?Invoice
    {
        return DB::transaction(function () use ($member, $by) {
            $fines = Fine::query()
                ->where('user_id', $member->id)
                ->where('amount_minor', '>', 0)
                ->whereNotIn('id', DB::table('invoice_lines')->whereNotNull('fine_id')->select('fine_id'))
                ->whereNotIn('id', DB::table('fine_reversals')->select('fine_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($fines->isEmpty()) {
                return null;
            }

            $lines = $fines->map(function (Fine $f) {
                $type = $f->type instanceof \BackedEnum ? $f->type->value : (string) $f->type;

                return [
                    'type'              => 'fine',
                    'description'       => Str::limit(ucfirst($type).' fine: '.$f->reason, 250),
                    'quantity'          => 1,
                    'unit_amount_minor' => $f->amount_minor,
                    'fine_id'           => $f->id,
                ];
            })->all();

            return $this->invoices->issue($member, $lines, $by);
        });
    }
}
