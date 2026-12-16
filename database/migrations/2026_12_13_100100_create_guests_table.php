<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            // Null until the details step: a guest starts as just a phone number.
            $table->string('name')->nullable();
            // Null only for walk-in and VIP bookings made by an admin without a number.
            $table->string('phone_e164', 20)->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('email')->nullable()->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->text('nic')->nullable()->comment('NIC or passport, encrypted');
            $table->boolean('whatsapp_opt_in')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
