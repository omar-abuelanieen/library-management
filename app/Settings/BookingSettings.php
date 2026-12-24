<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BookingSettings extends Settings
{
    public int $max_days_ahead;    
    public int $fee_per_day_minor; 
    public int $deposit_percent;   
    public int $deposit_minutes;   
    public int $free_cancel_days;  

    public static function group(): string
    {
        return 'booking';
    }
}