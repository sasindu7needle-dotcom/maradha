<?php

namespace App\Models;

use App\Enums\GallerySource;
use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\Sortable;
use Database\Factories\GalleryImageFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A photo stored as WebP in several widths. Created by App\Services\GalleryImporter. */
#[Guarded(['id'])]
class GalleryImage extends Model
{
    /** @use HasFactory<GalleryImageFactory> */
    use BelongsToParty, HasFactory, Sortable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'widths' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'source' => GallerySource::class,
            'in_hero' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** URL of one size, the largest by default. */
    public function url(?int $width = null): string
    {
        return Storage::disk('public')->url($this->path.'-'.($width ?? $this->width).'.webp');
    }

    public function srcset(): string
    {
        return collect($this->widths)->map(fn (int $width) => "{$this->url($width)} {$width}w")->implode(', ');
    }
}
