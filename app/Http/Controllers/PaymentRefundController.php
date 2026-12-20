<?php

namespace App\Http\Controllers;

use App\Http\Requests\Payment\StoreRefundRequest;
use App\Models\Payment;
use App\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class PaymentRefundController extends Controller
{
    public function __construct(private readonly RefundService $refunds) {}

    public function store(StoreRefundRequest $request, Payment $payment): JsonResponse
    {
        Gate::authorize('refund', $payment);

        $refund = $this->refunds->refund(
            $payment,
            $request->validated('amount_minor'),
            $request->user(),
            $request->validated('reason'),
            $request->validated('idempotency_key'),
        );

        return response()->json(['data' => $refund], 201);
    }
}
