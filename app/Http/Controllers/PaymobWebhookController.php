<?php

namespace App\Http\Controllers;

use App\Models\WebhookEvent;
use App\Payments\Paymob\PaymobHmac;
use App\Payments\Paymob\PaymobWebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymobWebhookController extends Controller
{
    public function __invoke(Request $request, PaymobWebhookProcessor $processor): JsonResponse
    {
        $obj = $request->input('obj');

        if (! is_array($obj) || ! PaymobHmac::valid($obj, $request->query('hmac'))) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $event = WebhookEvent::createOrFirst(
            ['provider' => 'paymob', 'payload_hash' => hash('sha256', $request->getContent())],
            ['payload' => $request->json()->all()],
        );

        if ($event->wasRecentlyCreated || $event->status === 'failed') {
            $processor->handle($event);
        }

        return response()->json(['received' => true]);
    }
}
