<?php
namespace App\Support;

use App\Models\TwoFactorChallenge;
use App\Models\User;

final class SignInResult
{
    public function __construct(
        public readonly User $user,
        public readonly ?string $token = null,
        public readonly ?TwoFactorChallenge $challenge = null,
    ) {}

    public function requiresTwoFactor(): bool
    {
        return $this->challenge !== null;
    }
}
