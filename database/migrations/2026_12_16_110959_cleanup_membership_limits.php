<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_plans', function (Blueprint $table) {
            $table->dropColumn('max_borrowed_copies');
        });

        Schema::table('memberships', function (Blueprint $table) {
            $table->unsignedSmallInteger('lost_after_days')->nullable()->after('borrow_days');
        });
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->dropColumn('lost_after_days');
        });

        Schema::table('membership_plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('max_borrowed_copies')->default(0);
        });
    }
};