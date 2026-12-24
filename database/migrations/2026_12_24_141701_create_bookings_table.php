<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
  public function up(): void
{
    Schema::create('bookings', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained();
        $table->foreignId('title_id')->constrained();
        $table->foreignId('copy_id')->constrained();
        $table->foreignId('invoice_id')->nullable()->constrained();

        $table->date('start_date');
        $table->date('end_date');
        $table->string('status')->default('pending_payment');

        $table->unsignedBigInteger('total_fee_minor');
        $table->unsignedBigInteger('deposit_minor');
        $table->timestamp('deposit_due_at');
        $table->date('free_cancel_until');
        $table->timestamps();

        $table->index(['copy_id', 'start_date', 'end_date']);
        $table->index(['user_id', 'status']);
    });
}
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
