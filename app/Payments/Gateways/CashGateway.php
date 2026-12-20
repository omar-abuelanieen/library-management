<?php
namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGatewayInterface;
use App\Payments\GatewayResult;

final class CashGateway implements PaymentGatewayInterface
{
    public function method(): PaymentMethod
    {
        return PaymentMethod::Cash;
    }

public function charge(Payment $payment, string $reference): GatewayResult    {
        return GatewayResult::succeeded();
    }

    public function refund(Payment $payment, int $amountMinor): GatewayResult
    {
        return GatewayResult::succeeded();
    }
}
