<?php

namespace App\Console\Commands;

use App\Enums\GallerySource;
use App\Enums\Party;
use App\Services\EventDetails;
use App\Services\GalleryImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ImportGallery extends Command
{
    protected $signature = 'gallery:import {--event=christmas : christmas or new_year}';

    protected $description = 'Add photos from public/images/past-events and public/images/maradha to the gallery';

    public function handle(GalleryImporter $importer, EventDetails $event): int
    {
        if (! $party = Party::tryFrom($this->option('event'))) {
            $this->error('The event must be christmas or new_year.');

            return self::FAILURE;
        }

        $event->use($party);

        // A 24-megapixel photo takes roughly 100 MB once decoded.
        ini_set('memory_limit', '1G');

        $folders = [
            [config('gallery.past_events_path'), GallerySource::PastEvent, 'Guests at a past party at MaRadha Colombo'],
            [config('gallery.hotel_path'), GallerySource::Hotel, 'MaRadha Colombo'],
        ];

        $added = $skipped = 0;

        foreach ($folders as [$folder, $source, $alt]) {
            foreach (File::isDirectory($folder) ? File::files($folder) : [] as $file) {
                try {
                    $importer->import($file->getPathname(), $source, $alt) ? $added++ : $skipped++;
                } catch (RuntimeException $e) {
                    $this->warn("Skipped: {$e->getMessage()}");
                }
            }
        }

        $this->info("{$added} added, {$skipped} already in the gallery.");

        return self::SUCCESS;
    }
}
