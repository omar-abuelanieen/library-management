<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $settings = [
            'library.pickup_hours' => 24,
            'library.max_borrow_days' => 30,
            'library.late_fine_per_day_minor' => 500,
            'library.lost_fine_amount_minor' => 20000,
        ];

        foreach ($settings as $key => $value) {
            if (! $this->migrator->exists($key)) {
                $this->migrator->add($key, $value);
            }
        }
    }
};