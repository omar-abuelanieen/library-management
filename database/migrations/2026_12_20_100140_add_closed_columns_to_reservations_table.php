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
    Schema::table('reservations', function (Blueprint $table) {
        $table->timestamp('closed_at')->nullable()->after('status');
        $table->foreignId('closed_by')->nullable()->after('closed_at')
            ->constrained('users')->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('reservations', function (Blueprint $table) {
        $table->dropConstrainedForeignId('closed_by');
        $table->dropColumn('closed_at');
    });
}
};
