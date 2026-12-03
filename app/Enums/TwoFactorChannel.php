<?php

namespace App\Enums;

use App\Models\User;

enum TwoFactorChannel: string
{
    case Email = 'email';
    case Sms = 'sms';

    public function routeKey(): string
    {
        return match ($this) {
            self::Email => 'mail',
            self::Sms => 'sms',
        };
    }

    public function destinationFor(User $user): ?string
    {
        return match ($this) {
            self::Email => $user->email,
            self::Sms => $user->phone_verified_at ? $user->phone : null,
        };
    }
}
