<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('method', 20);   // cash, fake, paymob...
            $table->unsignedBigInteger('amount_minor');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['invoice_id', 'id']);
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_check CHECK (amount_minor > 0)');

        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('outcome', 20);   // succeeded أو failed
            $table->string('gateway_reference')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->foreignId('cash_session_id')->nullable()->constrained('cash_sessions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unsignedBigInteger('success_payment_id')->nullable()
                ->virtualAs("IF(outcome = 'succeeded', payment_id, NULL)");
            $table->unique('success_payment_id');

            $table->index(['payment_id', 'id']);
            $table->index(['cash_session_id', 'id']);
        });

        DB::statement("ALTER TABLE payment_attempts ADD CONSTRAINT payment_attempts_outcome_check
            CHECK (outcome IN ('succeeded', 'failed'))");

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('outcome', 20);   // succeeded أو failed
            $table->string('reason', 500);
            $table->string('gateway_reference')->nullable();
            $table->foreignId('cash_session_id')->nullable()->constrained('cash_sessions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['payment_id', 'id']);
            $table->index(['cash_session_id', 'id']);
        });

        DB::statement('ALTER TABLE refunds ADD CONSTRAINT refunds_amount_check CHECK (amount_minor > 0)');
        DB::statement("ALTER TABLE refunds ADD CONSTRAINT refunds_outcome_check CHECK (outcome IN ('succeeded', 'failed'))");

        Schema::create('money_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('method', 20);
            $table->bigInteger('amount_minor');
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->nullable()->unique()->constrained('payment_attempts')->restrictOnDelete();
            $table->foreignId('refund_id')->nullable()->unique()->constrained('refunds')->restrictOnDelete();
            $table->foreignId('cash_session_id')->nullable()->constrained('cash_sessions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['invoice_id', 'id']);
            $table->index(['cash_session_id', 'id']);
        });

        DB::statement('ALTER TABLE money_ledger_entries ADD CONSTRAINT money_ledger_amount_check CHECK (amount_minor <> 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('money_ledger_entries');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_attempts');
        Schema::dropIfExists('payments');
    }
};
