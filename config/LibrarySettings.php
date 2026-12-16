<?php
namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class LibrarySettings extends Settings
{
    public int $max_borrow_days;

    public static function group(): string
    {
        return 'library';
    }
}
