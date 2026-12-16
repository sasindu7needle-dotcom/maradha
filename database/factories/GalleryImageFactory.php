<?php

namespace Database\Factories;

use App\Enums\GallerySource;
use App\Models\GalleryImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GalleryImage> */
class GalleryImageFactory extends Factory
{
    public function definition(): array
    {
        $hash = fake()->unique()->sha256();

        return [
            'path' => 'gallery/'.substr($hash, 0, 24),
            'widths' => [480, 960, 1920],
            'width' => 1920,
            'height' => 1280,
            'alt' => 'Guests at a party',
            'source' => GallerySource::PastEvent,
            'source_hash' => $hash,
        ];
    }
}
