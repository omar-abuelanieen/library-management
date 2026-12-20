<?php

namespace App\Payments\Paymob;

use App\Enums\PaymentOutcome;
use App\Models\PaymentIntent;
use App\Models\WebhookEvent;
use App\Services\PaymentService;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Throwable;

final class PaymobWebhookProcessor
{
    public function __construct(private PaymentService $payments) {}

    public function handle(WebhookEvent $event): void
    {
        try {
            $this->process($event->payload['obj'] ?? []);

            $event->update([
                'status'       => 'processed',
                'processed_at' => now(),
                'last_error'   => null,
                'attempts'     => $event->attempts + 1,
            ]);
        } catch (Throwable $e) {
            report($e);

            $event->update([
                'status'     => 'failed',
                'last_error' => Str::limit($e->getMessage(), 1000),
                'attempts'   => $event->attempts + 1,
            ]);
        }
    }

    private function process(array $obj): void
    {
        // الاسترداد: هنتعامل معاه في الخطوة 6
        if (($obj['is_refunded'] ?? false) || ($obj['has_parent_transaction'] ?? false)) {
            return;
        }

        // لسه pending عند Paymob: مفيش حاجة نحسمها
        if ($obj['pending'] ?? false) {
            return;
        }

        $reference = Arr::get($obj, 'order.merchant_order_id')
            ?? Arr::get($obj, 'payment_key_claims.extra.intent_reference');

        $intent = PaymentIntent::where('reference', $reference)->first()
            ?? throw new \RuntimeException("No payment intent for reference [{$reference}].");

        $payment = $intent->payment;

        if ((int) ($obj['amount_cents'] ?? 0) !== $payment->amount_minor
            || ($obj['currency'] ?? null) !== config('paymob.currency')) {
            throw new \RuntimeException("Amount or currency mismatch for intent [{$intent->id}].");
        }

        $succeeded = (bool) ($obj['success'] ?? false);

        $this->payments->resolveIntent(
            $intent->id,
            $succeeded ? PaymentOutcome::Succeeded : PaymentOutcome::Failed,
            (string) ($obj['id'] ?? ''),
            $succeeded ? null : Str::limit((string) Arr::get($obj, 'data.message', 'declined'), 500, ''),
        );
    }
}
