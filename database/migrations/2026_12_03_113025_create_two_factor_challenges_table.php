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
    Schema::create('two_factor_challenges', function (Blueprint $table) {
        $table->ulid('id')->primary();                       
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->string('purpose', 30);
        $table->string('channel', 20);
        $table->string('destination');
        $table->string('code_hash', 64);
        $table->unsignedSmallInteger('attempts')->default(0);
        $table->timestamp('expires_at');
        $table->timestamp('consumed_at')->nullable();
        $table->timestamps();

        $table->index(['user_id', 'purpose']);
    });
}

public function down(): void
{
    Schema::dropIfExists('two_factor_challenges');
}
};
