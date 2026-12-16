<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20)->comment('mock, payhere, manual');
            $table->string('gateway_ref')->nullable();
            $table->unsignedBigInteger('amount')->comment('Cents');
            $table->char('currency', 3)->default('LKR');
            $table->string('status', 10)->default('pending');
            $table->string('method', 15)->default('card')->comment('card, cash, bank, complimentary');
            $table->json('payload')->nullable()->comment('Raw gateway response, never card details');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // A gateway callback delivered twice can't record a second payment.
            $table->unique(['gateway', 'gateway_ref']);
            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
