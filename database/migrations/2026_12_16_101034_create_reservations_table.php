<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::create('reservations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
        $table->foreignId('copies_id')->constrained('copies')->restrictOnDelete();
        $table->string('status', 20)->default('active');
        $table->dateTime('expires_at');
        $table->dateTime('collected_at')->nullable();
        $table->dateTime('cancelled_at')->nullable();
        $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
        $table->dateTime('expired_at')->nullable();
        $table->dateTime('expiring_notified_at')->nullable();
        $table->timestamps();

        $table->unsignedBigInteger('active_copy_id')->nullable()
            ->virtualAs("IF(status = 'active', copies_id, NULL)");
        $table->unique('active_copy_id');

        $table->index(['user_id', 'status']);
        $table->index(['status', 'expires_at']);
    });
}
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};