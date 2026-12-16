<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tickets are drawn when asked for, so they always show the current event details. */
    public function up(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn('pdf_path'));
    }

    public function down(): void
    {
        Schema::table('tickets', fn (Blueprint $table) => $table->string('pdf_path')->nullable());
    }
};
