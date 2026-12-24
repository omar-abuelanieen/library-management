<?php

namespace App\Http\Controllers;

use App\Enums\PaymentOutcome;
use App\Exceptions\ConflictException;
use App\Models\Borrowing;
use App\Models\InvoiceLine;
use App\Models\Payment;
use App\Services\InvoiceLifecycleService;
use App\Services\RefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RefundLostFineController extends Controller
{
    public function __invoke(Request $request, Borrowing $borrowing, RefundService $refunds, InvoiceLifecycleService $lifecycle)
    {
        abort_unless($request->user()->can('circulation.manage'), 403);

        $key = $request->header('Idempotency-Key');
        abort_if(! $key, 422, 'Idempotency-Key header is required.');

        $fine = $borrowing->fines()->where('type', 'lost')->with('reversal')->first();

        if (! $fine?->reversal) {
            throw new ConflictException('The lost fine is not reversed.', 'lost_fine_not_reversed');
        }

        $invoice = InvoiceLine::where('fine_id', $fine->id)->firstOrFail()->invoice;

        foreach (Payment::where('invoice_id', $invoice->id)->get() as $payment) {
            if (! $payment->attempts()->where('outcome', PaymentOutcome::Succeeded->value)->exists()) {
                continue;
            }

            $left = $payment->amount_minor - (int) $payment->refunds()
                ->where('outcome', PaymentOutcome::Succeeded->value)
                ->sum('amount_minor');

            if ($left > 0) {
                Gate::authorize('refund', $payment);

                $refund = $refunds->refund($payment, $left, $request->user(), 'Lost book found.', "{$key}-{$payment->id}");

                abort_if($refund->outcome !== PaymentOutcome::Succeeded, 409, 'Refund failed.');
            }
        }

        $lifecycle->void($invoice, 'Lost book found.', $request->user());

        return response()->json(['message' => 'Lost fine refunded.']);
    }
}