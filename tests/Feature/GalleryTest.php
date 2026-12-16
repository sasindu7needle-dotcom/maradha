<?php

use App\Enums\GallerySource;
use App\Models\GalleryImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->folder = storage_path('framework/testing/photos');
    File::ensureDirectoryExists("{$this->folder}/past");
    config(['gallery.past_events_path' => "{$this->folder}/past", 'gallery.hotel_path' => "{$this->folder}/hotel"]);
});

afterEach(fn () => File::deleteDirectory($this->folder));

function photo(string $path, int $width, int $height): void
{
    imagejpeg(imagecreatetruecolor($width, $height), $path);
}

test('photos are resized to WebP and imported once', function () {
    photo("{$this->folder}/past/party.jpg", 2400, 1600);

    $this->artisan('gallery:import')->expectsOutputToContain('1 added')->assertSuccessful();

    $image = GalleryImage::sole();
    expect($image)
        ->widths->toBe([480, 960, 1920])
        ->width->toBe(1920)
        ->height->toBe(1280)
        ->source->toBe(GallerySource::PastEvent)
        ->and($image->srcset())->toContain('-480.webp 480w', '-1920.webp 1920w');

    foreach ($image->widths as $width) {
        $size = getimagesizefromstring(Storage::disk('public')->get("{$image->path}-{$width}.webp"));
        expect($size[0])->toBe($width)->and($size['mime'])->toBe('image/webp');
    }

    $image->update(['caption' => 'Edited by an admin']);
    $this->artisan('gallery:import')->expectsOutputToContain('0 added, 1 already');
    expect(GalleryImage::sole()->caption)->toBe('Edited by an admin');
});

test('small photos are not enlarged', function () {
    photo("{$this->folder}/past/small.jpg", 700, 500);

    $this->artisan('gallery:import');

    expect(GalleryImage::sole()->widths)->toBe([480, 700]);
});

test('a file that is not a photo is skipped without stopping the import', function () {
    File::put("{$this->folder}/past/a-broken.jpg", 'not an image');
    photo("{$this->folder}/past/b-good.jpg", 600, 400);

    $this->artisan('gallery:import')->expectsOutputToContain('a-broken.jpg')->assertSuccessful();

    expect(GalleryImage::count())->toBe(1);
});

test('hotel photos are only downloaded once permission is confirmed', function () {
    config([
        'gallery.hotel_photos' => ['https://hotel.test/roof.jpg', 'https://hotel.test/missing.jpg'],
        'gallery.hotel_logos' => [],
    ]);
    Http::fake([
        'hotel.test/roof.jpg' => Http::response('image', 200, ['Content-Type' => 'image/jpeg']),
        'hotel.test/missing.jpg' => Http::response('<html>', 200, ['Content-Type' => 'text/html']),
    ]);
    $question = 'Has MaRadha given permission to use its photos and logos on this site?';

    $this->artisan('gallery:download-hotel')->expectsConfirmation($question, 'no')->assertFailed();
    Http::assertNothingSent();

    $this->artisan('gallery:download-hotel')
        ->expectsConfirmation($question, 'yes')
        ->expectsOutputToContain('missing.jpg')
        ->assertFailed();
    expect(File::exists("{$this->folder}/hotel/roof.jpg"))->toBeTrue()
        ->and(File::exists("{$this->folder}/hotel/missing.jpg"))->toBeFalse();
});
