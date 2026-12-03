<?php
namespace App\Events;

use App\Enums\TwoFactorChannel;

class TwoFactorCodeIssued
{
    public function __construct(
        public readonly string $challengeId,
        public readonly string $code,
        public readonly TwoFactorChannel $channel,
        public readonly string $destination,
        public readonly ?string $locale,
    ) {}
}
