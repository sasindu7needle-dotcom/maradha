<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Claimed before sending, so a reminder can never go out twice.
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('day_reminder_at')->nullable();
            $table->timestamp('hours_reminder_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn(['day_reminder_at', 'hours_reminder_at']));
    }
};
