<?php
namespace App\Services;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceService
{
    /**
     * @param  array<int,
     */
    public function issue(User $member, array $lines, User $by): Invoice
    {
        if ($lines === []) {
            throw new InvalidArgumentException('An invoice needs at least one line.');
        }

        $prepared = array_map(function (array $line) {
            $quantity = $line['quantity'] ?? 1;
            $line['quantity'] = $quantity;

            return $line;
        }, $lines);

        foreach ($prepared as &$line) {
            $line['amount_minor'] = $line['quantity'] * $line['unit_amount_minor'];
        }
        unset($line);

        if (array_sum(array_column($prepared, 'amount_minor')) <= 0) {
            throw new InvalidArgumentException('An invoice total must be greater than zero.');
        }

        return DB::transaction(function () use ($member, $prepared, $by) {
            $invoice = Invoice::create([
                'number'     => $this->nextNumber(),
                'user_id'    => $member->id,
                'currency'   => config('money.currency'),
                'created_by' => $by->id,
            ]);

            $invoice->lines()->createMany($prepared);

            return $invoice;
        });
    }

    private function nextNumber(): int
    {
        $row = DB::table('number_sequences')
            ->where('name', 'invoices')
            ->lockForUpdate()
            ->first();

        $next = $row->value + 1;

        DB::table('number_sequences')->where('name', 'invoices')->update(['value' => $next]);

        return $next;
    }
}
