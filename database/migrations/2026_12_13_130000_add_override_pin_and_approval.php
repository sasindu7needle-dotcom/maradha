<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hashed. Lets an admin approve an override on a gatekeeper's phone.
        Schema::table('users', fn (Blueprint $table) => $table->string('override_pin')->nullable()->after('password'));

        // The admin who allowed an override: themselves, or whoever entered a PIN.
        Schema::table('checkins', fn (Blueprint $table) => $table->foreignId('approved_by')->nullable()->after('override_reason')->constrained('users')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('checkins', fn (Blueprint $table) => $table->dropConstrainedForeignId('approved_by'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('override_pin'));
    }
};
