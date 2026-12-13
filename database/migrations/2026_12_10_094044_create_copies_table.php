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
        Schema::create('copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained()->restrictOnDelete();
            $table->string('barcode',20)->nullable()->unique();
            $table->string('status',20)->default('available');
            $table->string('acquisition',20);
            $table->unsignedInteger('price_minor')->nullable();
            $table->foreignId('purchase_order_line_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('unit_number')->nullable();


            $table->timestamps();
            $table->unique(['purchase_order_line_id', 'unit_number']);
            $table->index(['title_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('copies');
    }
};
