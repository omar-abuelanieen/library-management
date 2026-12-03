<?php
// app/Services/LocaleService.php
namespace App\Services;

use App\Enums\Locale;
use App\Models\User;

class LocaleService
{
    public function set(User $user, Locale $locale): User
    {
        $user->update(['locale' => $locale->value]);

        return $user;
    }

    public function clear(User $user): User
    {
        $user->update(['locale' => null]);

        return $user;
    }
}
