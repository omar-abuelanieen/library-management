<?php
namespace App\Payments;

use App\Enums\PaymentMethod;
use App\Payments\Contracts\PaymentGatewayInterface;
use DomainException;

final class PaymentGatewayManager
{
    /** @param iterable<PaymentGatewayInterface> $gateways */
    public function __construct(private iterable $gateways) {}

    public function for(PaymentMethod $method): PaymentGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->method() === $method) {
                return $gateway;
            }
        }

        throw new DomainException("No payment gateway available for [{$method->value}].");
    }
}
