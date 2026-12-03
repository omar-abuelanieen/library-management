<?php
namespace App\Enums;

enum Locale: string
{
    case En = 'en';
    case Ar = 'ar';

    public static function codes(): array
    {
        return array_column(self::cases(), 'value');
    }
}
