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
        Schema::table('author_title', function (Blueprint $table) {
             $table->string('role', 20)->default('author');

               $table->unique(['title_id', 'role']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::table('author_title', function (Blueprint $table) {
            $table->dropUnique(['title_id', 'role']);
            $table->dropColumn('role');
        });
    }
};
