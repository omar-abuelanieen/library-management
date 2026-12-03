<?php
// app/Support/UserRules.php
namespace App\Support;

class UserRules
{
    public static function name(): array
    {
        return ['required', 'string', 'max:255'];
    }

    public static function email(): array
    {
        return ['required', 'email', 'max:255', 'unique:users,email'];
    }

    public static function password(): array
    {
        return ['required', 'string', 'min:8'];
    }
}
