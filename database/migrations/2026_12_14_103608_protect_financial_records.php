<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $immutable = [
        'fines',
        'invoices',
        'invoice_lines',
        'invoice_adjustments',
        'invoice_events',
        'payments',
        'payment_attempts',
        'refunds',
        'money_ledger_entries',
        'cash_session_adjustments',
    ];

    public function up(): void
    {
        foreach ($this->immutable as $table) {
            DB::unprepared("
                CREATE TRIGGER {$table}_block_update BEFORE UPDATE ON {$table}
                FOR EACH ROW SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Financial records are immutable: updates are not allowed'
            ");

            DB::unprepared("
                CREATE TRIGGER {$table}_block_delete BEFORE DELETE ON {$table}
                FOR EACH ROW SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Financial records are immutable: deletes are not allowed'
            ");
        }

        DB::unprepared("
            CREATE TRIGGER cash_sessions_guard_update BEFORE UPDATE ON cash_sessions
            FOR EACH ROW
            BEGIN
                IF OLD.closed_at IS NOT NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A closed cash session cannot be changed';
                END IF;
                IF NEW.user_id <> OLD.user_id
                   OR NEW.opening_minor <> OLD.opening_minor
                   OR NEW.opened_at <> OLD.opened_at THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cash session opening data cannot be changed';
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER cash_sessions_block_delete BEFORE DELETE ON cash_sessions
            FOR EACH ROW SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Financial records are immutable: deletes are not allowed'
        ");

        DB::unprepared("
            CREATE TRIGGER memberships_guard_update BEFORE UPDATE ON memberships
            FOR EACH ROW
            BEGIN
                IF NOT (NEW.user_id <=> OLD.user_id
                    AND NEW.membership_plan_id <=> OLD.membership_plan_id
                    AND NEW.invoice_id <=> OLD.invoice_id
                    AND NEW.plan_name <=> OLD.plan_name
                    AND NEW.fee_minor <=> OLD.fee_minor
                    AND NEW.duration_days <=> OLD.duration_days
                    AND NEW.borrowing_limit <=> OLD.borrowing_limit
                    AND NEW.reservation_limit <=> OLD.reservation_limit
                    AND NEW.borrow_days <=> OLD.borrow_days
                    AND NEW.starts_at <=> OLD.starts_at
                    AND NEW.expires_at <=> OLD.expires_at
                    AND NEW.created_at <=> OLD.created_at) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Membership terms and dates cannot be changed';
                END IF;

                IF (OLD.expiring_notified_at IS NOT NULL AND NOT (NEW.expiring_notified_at <=> OLD.expiring_notified_at))
                   OR (OLD.expired_notified_at IS NOT NULL AND NOT (NEW.expired_notified_at <=> OLD.expired_notified_at)) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Membership notification marks are write-once';
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER memberships_block_delete BEFORE DELETE ON memberships
            FOR EACH ROW SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Financial records are immutable: deletes are not allowed'
        ");
    }

    public function down(): void
    {
        foreach ($this->immutable as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_block_update");
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_block_delete");
        }

        DB::unprepared('DROP TRIGGER IF EXISTS cash_sessions_guard_update');
        DB::unprepared('DROP TRIGGER IF EXISTS cash_sessions_block_delete');
        DB::unprepared('DROP TRIGGER IF EXISTS memberships_guard_update');
        DB::unprepared('DROP TRIGGER IF EXISTS memberships_block_delete');
    }
};
