<?php
// app/Payments/Gateways/FakeGateway.php
namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Payments\Contracts\PaymentGatewayInterface;
use App\Payments\GatewayResult;

final class FakeGateway implements PaymentGatewayInterface
{
    /** @var array<int, GatewayResult> */
    private array $chargeQueue = [];

    /** @var array<int, GatewayResult> */
    private array $refundQueue = [];

    private int $counter = 0;

    public function method(): PaymentMethod
    {
        return PaymentMethod::Card; 
    }

    public function willSucceed(): self
    {
        $this->chargeQueue[] = GatewayResult::succeeded($this->ref());
        return $this;
    }

    public function willFail(string $reason = 'card_declined'): self
    {
        $this->chargeQueue[] = GatewayResult::failed($reason, $this->ref());
        return $this;
    }

    public function willRefundSucceed(): self
    {
        $this->refundQueue[] = GatewayResult::succeeded($this->ref());
        return $this;
    }

    public function willRefundFail(string $reason = 'refund_rejected'): self
    {
        $this->refundQueue[] = GatewayResult::failed($reason, $this->ref());
        return $this;
    }

    public function charge(Payment $payment): GatewayResult
    {
        return array_shift($this->chargeQueue) ?? GatewayResult::succeeded($this->ref());
    }

    public function refund(Payment $payment, int $amountMinor): GatewayResult
    {
        return array_shift($this->refundQueue) ?? GatewayResult::succeeded($this->ref());
    }

    private function ref(): string
    {
        return 'fake_' . ++$this->counter;
    }
}
