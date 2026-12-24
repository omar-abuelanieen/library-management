<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
  public function up(): void
{
    $this->migrator->add('booking.max_days_ahead', 60);
    $this->migrator->add('booking.fee_per_day_minor', 500);
    $this->migrator->add('booking.deposit_percent', 25);
    $this->migrator->add('booking.deposit_minutes', 30);
    $this->migrator->add('booking.free_cancel_days', 2);
}
};
