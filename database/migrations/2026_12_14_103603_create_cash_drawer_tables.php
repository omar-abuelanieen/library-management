<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('opening_minor');
            $table->timestamp('opened_at')->useCurrent();

            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('counted_minor')->nullable();
            $table->bigInteger('expected_minor')->nullable();
            $table->bigInteger('difference_minor')->nullable();
            $table->boolean('flagged')->default(false);
            $table->string('closing_note', 500)->nullable();

            $table->unsignedBigInteger('open_user_id')->nullable()
                ->virtualAs('IF(closed_at IS NULL, user_id, NULL)');
            $table->unique('open_user_id');

            $table->index(['user_id', 'id']);
        });

        DB::statement('ALTER TABLE cash_sessions ADD CONSTRAINT cash_sessions_closing_check CHECK (
            (closed_at IS NULL AND counted_minor IS NULL AND expected_minor IS NULL AND difference_minor IS NULL)
            OR
            (closed_at IS NOT NULL AND counted_minor IS NOT NULL AND expected_minor IS NOT NULL
                AND difference_minor = CAST(counted_minor AS SIGNED) - expected_minor)
        )');

        Schema::create('cash_session_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_session_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount_minor');
            $table->string('reason', 500);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['cash_session_id', 'id']);
        });

        DB::statement('ALTER TABLE cash_session_adjustments ADD CONSTRAINT cash_session_adjustments_amount_check CHECK (amount_minor <> 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_session_adjustments');
        Schema::dropIfExists('cash_sessions');
    }
};
