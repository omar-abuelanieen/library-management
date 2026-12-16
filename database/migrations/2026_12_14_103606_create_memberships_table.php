<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('membership_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->unique()->constrained()->restrictOnDelete();
            $table->string('plan_name', 100);
            $table->unsignedBigInteger('fee_minor');
            $table->unsignedSmallInteger('duration_days');
            $table->unsignedSmallInteger('borrowing_limit');
            $table->unsignedSmallInteger('reservation_limit');
            $table->unsignedSmallInteger('borrow_days');

            $table->dateTime('starts_at');
            $table->dateTime('expires_at');

            $table->timestamp('expiring_notified_at')->nullable();
            $table->timestamp('expired_notified_at')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'expires_at']);
            $table->index('expires_at');
        });

        DB::statement('ALTER TABLE memberships ADD CONSTRAINT memberships_period_check CHECK (expires_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
