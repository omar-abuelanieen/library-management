<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('library.max_borrow_days', 14);
    }
    public int $invoice_overdue_after_days;
public int $overdue_balance_limit_minor;
};
