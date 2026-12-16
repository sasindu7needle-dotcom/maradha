<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->string('path')->comment('Public disk path without the -{width}.webp ending');
            $table->json('widths')->comment('Sizes generated, smallest first');
            $table->unsignedInteger('width')->comment('Of the largest size');
            $table->unsignedInteger('height');
            $table->string('alt')->default('');
            $table->string('caption')->nullable();
            $table->string('source', 15)->default('upload')->comment('past_event, hotel or upload');
            $table->char('source_hash', 64)->unique()->comment('SHA-256 of the original, stops duplicates');
            $table->boolean('in_hero')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('lineup_artists', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role')->nullable()->comment('DJ, live band, host');
            $table->text('bio')->nullable();
            $table->string('image_path')->nullable();
            $table->time('plays_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question')->unique();
            $table->text('answer');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('lineup_artists');
        Schema::dropIfExists('gallery_images');
    }
};
