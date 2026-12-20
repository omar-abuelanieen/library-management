<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrowings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('copies_id')->constrained('copies')->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->unique()
                ->constrained('reservations')->restrictOnDelete();
            $table->foreignId('checked_out_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('returned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('borrowed_at');
            $table->dateTime('due_at');
            $table->dateTime('lost_after_at'); 
            $table->dateTime('lost_at')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->dateTime('due_soon_notified_at')->nullable();
            $table->dateTime('overdue_notified_at')->nullable();
            $table->timestamps();

            $table->unsignedBigInteger('open_copy_id')->nullable()
->virtualAs('IF(returned_at IS NULL, copies_id, NULL)');
            $table->unique('open_copy_id');

            $table->index(['user_id', 'returned_at']);
            $table->index(['returned_at', 'due_at']);
            $table->index(['returned_at', 'lost_at', 'lost_after_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowings');
    }
};