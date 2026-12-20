<?php
namespace App\Payments;

use App\Enums\PaymentOutcome;

final readonly class GatewayResult
{
    private function __construct(
        public PaymentOutcome $outcome,
        public ?string $reference = null,
        public ?string $failureReason = null,
        public ?string $checkoutUrl = null,
    ) {}

    public static function succeeded(?string $reference = null): self
    {
        return new self(PaymentOutcome::Succeeded, $reference);
    }

    public static function failed(string $reason, ?string $reference = null): self
    {
        return new self(PaymentOutcome::Failed, $reference, $reason);
    }

    public static function pending(string $reference, string $checkoutUrl): self
    {
        return new self(PaymentOutcome::Pending, $reference, null, $checkoutUrl);
    }

    public function isSucceeded(): bool
    {
        return $this->outcome === PaymentOutcome::Succeeded;
    }

    public function isPending(): bool
    {
        return $this->outcome === PaymentOutcome::Pending;
    }
}
