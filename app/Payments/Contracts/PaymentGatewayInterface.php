<?php
namespace App\Payments\Contracts;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Payments\GatewayResult;

interface PaymentGatewayInterface
{
    public function method(): PaymentMethod;

public function charge(Payment $payment, string $reference): GatewayResult;
    public function refund(Payment $payment, int $amountMinor): GatewayResult;
}
