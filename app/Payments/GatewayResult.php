<?php
namespace App\Payments;

use App\Enums\PaymentOutcome;

final readonly class GatewayResult
{
    private function __construct(
        public PaymentOutcome $outcome,
        public ?string $reference = null,
        public ?string $failureReason = null,
    ) {}

    public static function succeeded(?string $reference = null): self
    {
        return new self(PaymentOutcome::Succeeded, $reference);
    }

    public static function failed(string $reason, ?string $reference = null): self
    {
        return new self(PaymentOutcome::Failed, $reference, $reason);
    }

    public function isSucceeded(): bool
    {
        return $this->outcome === PaymentOutcome::Succeeded;
    }
}
