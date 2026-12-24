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
    Schema::create('locations', function (Blueprint $table) {
        $table->id();
        $table->string('name', 100)->unique();
        $table->timestamps();
    });

    Schema::table('copies', function (Blueprint $table) {
        $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
    });
}

public function down(): void
{
    Schema::table('copies', fn (Blueprint $table) => $table->dropConstrainedForeignId('location_id'));
    Schema::dropIfExists('locations');
}
};
