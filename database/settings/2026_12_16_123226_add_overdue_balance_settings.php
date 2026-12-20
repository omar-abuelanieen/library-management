<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('library.invoice_overdue_after_days', 7);
        $this->migrator->add('library.overdue_balance_limit_minor', 5000);
    }
};