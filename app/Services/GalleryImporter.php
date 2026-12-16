<?php

namespace App\Services;

use App\Enums\GallerySource;
use App\Models\GalleryImage;
use Illuminate\Support\Facades\Storage;

/** Adds photos to the gallery of the request's party. Used by gallery:import and by admin uploads. */
class GalleryImporter
{
    public function __construct(private ImageOptimizer $optimizer, private EventDetails $event) {}

    /**
     * Returns null when the same photo is already in the gallery, so imports can
     * be repeated without duplicating or resetting anything an admin has edited.
     */
    public function import(string $file, GallerySource $source, string $alt): ?GalleryImage
    {
        $hash = hash_file('sha256', $file);
        $party = $this->event->party();

        if (GalleryImage::forParty($party)->where('source_hash', $hash)->exists()) {
            return null;
        }

        $sizes = $this->optimizer->toWebp($file, config('gallery.widths'), config('gallery.quality'));
        // Each party keeps its own files, so deleting a photo from one leaves the other's.
        $path = 'gallery/'.$party->routePrefix().substr($hash, 0, 24);

        foreach ($sizes as $width => $size) {
            Storage::disk('public')->put("{$path}-{$width}.webp", $size['data']);
        }

        $largest = array_key_last($sizes);

        return GalleryImage::create([
            'event' => $party,
            'path' => $path,
            'widths' => array_keys($sizes),
            'width' => $largest,
            'height' => $sizes[$largest]['height'],
            'alt' => $alt,
            'source' => $source,
            'source_hash' => $hash,
            // Party photos lead the hero; hotel photos fill in when there are none.
            'in_hero' => true,
            'sort' => (GalleryImage::forParty($party)->max('sort') ?? 0) + 1,
        ]);
    }
}
