<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['lost_after_days' => 30, 'late_grace_days' => 0] as $name => $value) {
            DB::table('settings')->updateOrInsert(
                ['group' => 'circulation', 'name' => $name],
                ['locked' => 0, 'payload' => json_encode($value), 'created_at' => now(), 'updated_at' => now()],
            );
        }

        Schema::table('copies', function (Blueprint $table) {
            $table->unsignedBigInteger('price_minor')->nullable()->change();
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'circulation')
            ->whereIn('name', ['lost_after_days', 'late_grace_days'])->delete();
    }
};
