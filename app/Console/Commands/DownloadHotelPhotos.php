<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class DownloadHotelPhotos extends Command
{
    protected $signature = 'gallery:download-hotel';

    protected $description = "Download the hotel's photos and logos from maradha.lk (needs the hotel's permission)";

    public function handle(): int
    {
        if (! $this->confirm('Has MaRadha given permission to use its photos and logos on this site?')) {
            $this->warn('Nothing downloaded.');

            return self::FAILURE;
        }

        $photos = collect(config('gallery.hotel_photos'))
            ->mapWithKeys(fn (string $url) => [config('gallery.hotel_path').'/'.basename($url) => $url]);
        $logos = collect(config('gallery.hotel_logos'))
            ->mapWithKeys(fn (string $url, string $name) => [public_path("images/brand/{$name}") => $url]);

        $failed = 0;

        foreach ($photos->merge($logos) as $target => $url) {
            if (File::exists($target)) {
                continue;
            }

            if ($this->download($url, $target)) {
                $this->line('Saved '.basename($target));
            } else {
                $this->warn("Failed: {$url}");
                $failed++;
            }
        }

        if ($failed === 0) {
            $this->info('Done. Run gallery:import to add the photos to the gallery.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function download(string $url, string $target): bool
    {
        try {
            $response = Http::timeout(60)->get($url);
        } catch (ConnectionException) {
            return false;
        }

        // Hosts often answer a missing file with a web page and a 200 status.
        if (! $response->successful() || ! str_starts_with($response->header('Content-Type'), 'image/')) {
            return false;
        }

        File::ensureDirectoryExists(dirname($target));

        return File::put($target, $response->body()) !== false;
    }
}
