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
       Schema::create('author_title', function (Blueprint $table) {
    $table->foreignId('author_id')->constrained()->cascadeOnDelete();
    $table->foreignId('title_id')->constrained()->cascadeOnDelete();
    $table->timestamps();

    $table->primary(['author_id', 'title_id']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('author_title');
    }
};
