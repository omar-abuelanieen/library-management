<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('circulation.reservation_pickup_hours', 48);
        $this->migrator->add('circulation.reservation_expiring_soon_hours', 6);
        $this->migrator->add('circulation.due_soon_days', 2);
        $this->migrator->add('circulation.late_fine_daily_rate_minor', 500);
        $this->migrator->add('circulation.lost_fine_amount_minor', 20000);
        $this->migrator->add('circulation.balance_limit_minor', 5000);
    }
};
