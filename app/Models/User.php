<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Enums\TwoFactorChannel;
use Laravel\Sanctum\HasApiTokens;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
      use HasApiTokens, HasFactory, Notifiable, HasRoles,SoftDeletes;


    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'two_factor_channel' => TwoFactorChannel::class,
        ];
    }
    public function preferredLocale():?string{
        return $this->locale;
    }
public function memberships(): HasMany
{
    return $this->hasMany(Membership::class);
}

public function invoices(): HasMany
{
    return $this->hasMany(Invoice::class);
}

public function fines(): HasMany
{
    return $this->hasMany(Fine::class);
}

public function cashSessions(): HasMany
{
    return $this->hasMany(CashSession::class);
}

public function activeMembership(): ?Membership
{
    return $this->memberships()->active()->orderByDesc('expires_at')->first();
}
public function reservations(): HasMany
{
    return $this->hasMany(Reservation::class);
}

public function borrowings(): HasMany
{
    return $this->hasMany(Borrowing::class);
}
public const SYSTEM_EMAIL = 'system@library.invalid';

public static function system(): self
{
    return static::firstOrCreate(
        ['email' => self::SYSTEM_EMAIL],
        [
            'name'     => 'System',
            'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(64)),
        ],
    );
}
}
