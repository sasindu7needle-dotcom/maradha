<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            // Used in guest-facing URLs so booking numbers can't be guessed or counted.
            $table->uuid('public_id')->unique();
            $table->foreignId('guest_id')->constrained()->restrictOnDelete();
            // Null while a draft guest hasn't picked a ticket yet.
            $table->foreignId('ticket_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('promo_code_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);

            // Copied at booking time, so later price changes never alter a booking.
            $table->unsignedBigInteger('unit_price')->default(0)->comment('LKR cents');
            $table->unsignedBigInteger('discount')->default(0)->comment('LKR cents');
            $table->unsignedBigInteger('total')->default(0)->comment('LKR cents');

            $table->string('status', 20)->default('draft');
            $table->timestamp('hold_expires_at')->nullable();
            $table->json('additional_guests')->nullable();
            $table->text('special_requests')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->string('source', 10)->default('online');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['ticket_type_id', 'status']); // seats taken per ticket type
            $table->index(['status', 'hold_expires_at']); // releasing expired holds
            $table->index('created_at');
        });

        Schema::create('reservation_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_notes');
        Schema::dropIfExists('reservations');
    }
};
