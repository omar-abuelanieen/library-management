<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\InvoiceBalance;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvoicePaymentController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private InvoiceBalance $balances,
    ) {}

    public function index(Invoice $invoice): JsonResponse
    {
        Gate::authorize('viewPayments', $invoice);

        $payments = Payment::where('invoice_id', $invoice->id)
            ->with(['attempts', 'intents'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'data'            => PaymentResource::collection($payments),
            'balance_minor'   => $this->balances->for($invoice)['balance'],
            'available_minor' => $this->payments->availableFor($invoice),
        ]);
    }

    public function store(StorePaymentRequest $request, Invoice $invoice): JsonResponse
    {
        $method = PaymentMethod::from($request->validated('method'));

        Gate::authorize($method === PaymentMethod::Card ? 'pay' : 'takeCash', $invoice);

        $payment = $this->payments->start(
            $invoice,
            $request->validated('amount_minor'),
            $method,
            $request->user(),
            $request->validated('idempotency_key'),
        );

        return (new PaymentResource($payment->load(['attempts', 'intents'])))
            ->response()
            ->setStatusCode(201);
    }

    public function retry(Request $request, Payment $payment): PaymentResource
    {
        $invoice = Invoice::findOrFail($payment->invoice_id);

        if ($payment->method === PaymentMethod::Card) {
            Gate::authorize('pay', $invoice);
            $payment = $this->payments->retryOnline($payment, $request->user());
        } else {
            Gate::authorize('takeCash', $invoice);
            $this->payments->retry($payment, $request->user());
            $payment = Payment::findOrFail($payment->id);
        }

        return new PaymentResource($payment->load(['attempts', 'intents']));
    }
}
