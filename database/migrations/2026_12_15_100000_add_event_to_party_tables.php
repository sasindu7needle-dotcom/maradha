<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Everything recorded before the New Year party existed belongs to the Christmas party. */
return new class extends Migration
{
    /** Table => column that used to be unique by itself, and now is within a party. */
    private const UNIQUE = [
        'settings' => 'key',
        'ticket_types' => 'slug',
        'promo_codes' => 'code',
        'faqs' => 'question',
        'gallery_images' => 'source_hash',
    ];

    public function up(): void
    {
        foreach ([...array_keys(self::UNIQUE), 'lineup_artists', 'reservations'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->string('event', 20)->default('christmas')->after('id')->comment('App\Enums\Party');

                if ($column = self::UNIQUE[$name] ?? null) {
                    $table->dropUnique([$column]);
                    $table->unique(['event', $column]);
                }

                if ($name === 'reservations') {
                    $table->index(['event', 'status']); // seats taken in the venue, admin lists
                }
            });
        }
    }

    /** Fails if both parties use the same setting, slug or code: delete the second party's rows first. */
    public function down(): void
    {
        foreach ([...array_keys(self::UNIQUE), 'lineup_artists', 'reservations'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                if ($column = self::UNIQUE[$name] ?? null) {
                    $table->dropUnique(['event', $column]);
                    $table->unique($column);
                }

                if ($name === 'reservations') {
                    $table->dropIndex(['event', 'status']);
                }

                $table->dropColumn('event');
            });
        }
    }
};
