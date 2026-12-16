<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            // Unique: however often a payment is confirmed, a booking gets one ticket.
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('reference', 20)->unique()->comment('Read out at the gate');
            $table->uuid('token')->unique()->comment('What the QR code carries');
            $table->unsignedSmallInteger('admits');
            $table->unsignedSmallInteger('checked_in_count')->default(0);
            $table->string('status', 10)->default('valid');
            $table->string('pdf_path')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();
        });

        // Last line of defence: the database itself refuses to over-admit a ticket.
        DB::statement('ALTER TABLE tickets ADD CONSTRAINT tickets_not_over_admitted CHECK (checked_in_count <= admits)');

        Schema::create('checkins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('gate_name')->nullable();
            $table->unsignedSmallInteger('people_count');
            $table->string('method', 10)->default('otp');
            $table->string('override_reason')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkins');
        Schema::dropIfExists('tickets');
    }
};
