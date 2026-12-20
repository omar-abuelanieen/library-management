<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('idempotency_key', 100)->nullable()->after('user_id');
            $table->unique(['user_id', 'idempotency_key']);
        });

        Schema::create('payment_intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('reference', 64)->unique();
            $table->string('status', 20)->default('pending');
            $table->string('gateway_reference')->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->foreignId('payment_attempt_id')->nullable()->unique()
                ->constrained('payment_attempts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['payment_id', 'id']);
        });

        DB::statement("ALTER TABLE payment_intents ADD CONSTRAINT payment_intents_status_check
            CHECK (status IN ('pending', 'succeeded', 'failed', 'unapplied'))");

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20);
            $table->char('payload_hash', 64);
            $table->json('payload');
            $table->string('status', 20)->default('received');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'payload_hash']);
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('payment_intents');
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
