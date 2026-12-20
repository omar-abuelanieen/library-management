<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fines', function (Blueprint $table) {
            $table->unique(['source_type', 'source_id', 'type'], 'fines_source_type_unique');
        });

        Schema::create('fine_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fine_id')->unique()->constrained('fines')->restrictOnDelete();
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fine_reversals');

        Schema::table('fines', function (Blueprint $table) {
            $table->dropUnique('fines_source_type_unique');
        });
    }
};