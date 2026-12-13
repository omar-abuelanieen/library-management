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
    Schema::create('ledger_entries', function (Blueprint $table) {
        $table->id();
        $table->string('type', 30);
        $table->foreignId('copy_id')->constrained('copies')->restrictOnDelete();
        $table->foreignId('title_id')->constrained('titles')->restrictOnDelete();
        $table->string('status_before', 20)->nullable();
        $table->string('status_after', 20);
        $table->smallInteger('available_delta');
        $table->unsignedInteger('available_after');
        $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
        $table->string('reason', 500)->nullable();
        $table->nullableMorphs('source');              

        $table->foreignId('reverses_entry_id')->nullable()->unique()
            ->constrained('ledger_entries')->restrictOnDelete();

        $table->timestamp('created_at')->useCurrent();

        $table->index(['copy_id', 'id']);
        $table->index(['title_id', 'id']);
    });
}

public function down(): void
{
    Schema::dropIfExists('ledger_entries');
}
};
