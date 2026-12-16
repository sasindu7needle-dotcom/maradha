<?php

namespace App\Services;

use GdImage;
use RuntimeException;

/**
 * Turns a JPEG, PNG or WebP into WebP files at several widths.
 *
 * Re-encoding also strips metadata such as the GPS position phones embed.
 */
class ImageOptimizer
{
    /**
     * @param  list<int>  $widths
     * @return array<int, array{height: int, data: string}> width => image, smallest first
     *
     * @throws RuntimeException when the file isn't a readable image
     */
    public function toWebp(string $path, array $widths, int $quality): array
    {
        $image = $this->read($path);
        $original = imagesx($image);

        // Never enlarge: a small original keeps its own width as the largest size.
        $targets = array_filter($widths, fn (int $width) => $width < $original);
        $targets[] = min($original, max($widths));
        $targets = array_unique($targets);
        sort($targets);

        $result = [];

        foreach ($targets as $width) {
            $resized = $width === $original ? $image : imagescale($image, $width, -1, IMG_BICUBIC);

            ob_start();
            imagewebp($resized, null, $quality);
            $result[$width] = ['height' => imagesy($resized), 'data' => ob_get_clean()];
        }

        return $result;
    }

    private function read(string $path): GdImage
    {
        $type = @getimagesize($path)[2] ?? null;

        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            default => false,
        };

        if (! $image) {
            throw new RuntimeException(basename($path).' is not a readable JPEG, PNG or WebP image.');
        }

        imagepalettetotruecolor($image);
        imagesavealpha($image, true);

        return $type === IMAGETYPE_JPEG ? $this->upright($image, $path) : $image;
    }

    /** Phones save photos sideways plus a "rotate me" tag, which re-encoding would lose. */
    private function upright(GdImage $image, string $path): GdImage
    {
        $degrees = match (@exif_read_data($path)['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $degrees ? imagerotate($image, $degrees, 0) : $image;
    }
}
