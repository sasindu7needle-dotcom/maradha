<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // Proof that the person making this booking entered a code. A guest record
            // verified in the past proves nothing about who is typing the number now.
            $table->timestamp('verified_at')->nullable()->after('status');
            $table->string('verified_by', 10)->nullable()->after('verified_at')->comment('Channel the code was sent through');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', fn (Blueprint $table) => $table->dropColumn(['verified_at', 'verified_by']));
    }
};
