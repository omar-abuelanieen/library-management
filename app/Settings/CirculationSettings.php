<?php
namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class CirculationSettings extends Settings
{
    public int $reservation_pickup_hours;
    public int $reservation_expiring_soon_hours;
    public int $due_soon_days;
    public int $late_fine_daily_rate_minor;
    public int $lost_fine_amount_minor;
    public int $balance_limit_minor;
    public int $late_grace_days;   // جديد

    public static function group(): string
    {
        return 'circulation';
    }
}
