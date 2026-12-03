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
    Schema::table('users', function (Blueprint $table) {
        $table->string('phone', 20)->nullable();
        $table->timestamp('phone_verified_at')->nullable();
        $table->boolean('two_factor_enabled')->default(false);
        $table->string('two_factor_channel', 20)->nullable();
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['phone', 'phone_verified_at', 'two_factor_enabled', 'two_factor_channel']);
    });
}
    
};
