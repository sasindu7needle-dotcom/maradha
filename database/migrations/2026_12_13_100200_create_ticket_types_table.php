<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->json('perks')->nullable()->comment('What the ticket includes, one entry per line');
            $table->unsignedBigInteger('price')->comment('LKR cents');
            $table->unsignedInteger('quota')->comment('People, not bookings');
            $table->unsignedSmallInteger('max_per_booking')->default(6);
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('type', 10)->comment('percent or fixed');
            $table->unsignedBigInteger('value')->comment('Whole percent, or LKR cents when fixed');
            $table->unsignedInteger('usage_limit')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('ticket_types');
    }
};
