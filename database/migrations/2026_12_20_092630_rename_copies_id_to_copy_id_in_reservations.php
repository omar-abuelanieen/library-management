<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // العمود المولّد (active_key) وindex بتاعه معتمدين على العمود القديم، فبنشيلهم الأول لو موجودين
        if (Schema::hasColumn('reservations', 'active_key')) {
            $indexes = collect(DB::select("SHOW INDEX FROM reservations WHERE Column_name = 'active_key'"))
                ->pluck('Key_name')->unique();

            foreach ($indexes as $index) {
                DB::statement("ALTER TABLE reservations DROP INDEX `{$index}`");
            }

            DB::statement('ALTER TABLE reservations DROP COLUMN active_key');
        }

        // نشيل الـ foreign key على العمود القديم لو موجود (بنجيب اسمه الفعلي من الـ database)
        $foreignKey = DB::selectOne(
            "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reservations'
               AND COLUMN_NAME = 'copies_id' AND REFERENCED_TABLE_NAME IS NOT NULL"
        );

        if ($foreignKey) {
            DB::statement("ALTER TABLE reservations DROP FOREIGN KEY `{$foreignKey->name}`");
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->renameColumn('copies_id', 'copy_id');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreign('copy_id')->references('id')->on('copies')->restrictOnDelete();
        });

        // حجز نشط واحد لكل نسخة، على مستوى الـ database (لو STORED رفضها MariaDB استبدلها بـ PERSISTENT)
        DB::statement("ALTER TABLE reservations ADD COLUMN active_key BIGINT UNSIGNED
            GENERATED ALWAYS AS (IF(status = 'active', copy_id, NULL)) STORED");
        DB::statement('ALTER TABLE reservations ADD UNIQUE INDEX reservations_one_active_per_copy (active_key)');
    }

    public function down(): void
    {
        // تصحيح اسم: مفيش رجوع
    }
};
