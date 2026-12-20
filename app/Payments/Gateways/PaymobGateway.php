<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGatewayInterface;
use App\Payments\GatewayResult;
use Illuminate\Support\Facades\Http;

final class PaymobGateway implements PaymentGatewayInterface
{
    public function method(): PaymentMethod
    {
        return PaymentMethod::Card;
    }

    public function charge(Payment $payment, string $reference): GatewayResult
    {
        $user = $payment->user;
        $amount = $payment->amount_minor;

        // لو Paymob مردّش (timeout) الـ exception بتعدّي لفوق: مش عارفين اتعمل intention ولا لأ،
        // فالمحاولة تفضل pending والـ command المجدول يحسمها.
        $response = Http::baseUrl(config('paymob.base_url'))
            ->withToken(config('paymob.secret_key'), 'Token')
            ->acceptJson()
            ->timeout(15)
            ->post('/v1/intention/', [
                'amount'            => $amount,
                'currency'          => config('paymob.currency'),
                'payment_methods'   => [config('paymob.integration_id')],
                'items'             => [[
                    'name'        => "Invoice #{$payment->invoice_id}",
                    'amount'      => $amount,
                    'description' => "Payment for invoice #{$payment->invoice_id}",
                    'quantity'    => 1,
                ]],
                'billing_data'      => [
                    'first_name'   => $user->name ?: 'NA',
                    'last_name'    => 'NA',
                    'email'        => $user->email,
                    'phone_number' => $user->phone ?? '+201000000000',
                ],
                'special_reference' => $reference,
                'notification_url'  => config('paymob.notification_url'),
                'redirection_url'   => config('paymob.redirection_url'),
                'extras'            => ['payment_id' => $payment->id, 'intent_reference' => $reference],
            ]);

        if ($response->failed() || ! $response->json('client_secret')) {
            return GatewayResult::failed(
                'Paymob rejected the intention: HTTP '.$response->status(),
                $reference,
            );
        }

        $url = config('paymob.base_url').'/unifiedcheckout/?'.http_build_query([
            'publicKey'    => config('paymob.public_key'),
            'clientSecret' => $response->json('client_secret'),
        ]);

        return GatewayResult::pending($reference, $url);
    }

    public function refund(Payment $payment, int $amountMinor): GatewayResult
    {
        throw new \LogicException('Paymob refunds are not implemented yet.');
    }
   
}
