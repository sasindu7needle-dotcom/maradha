<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\Sortable;
use Database\Factories\LineupArtistFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'role', 'bio', 'image_path', 'plays_at', 'is_active', 'sort'])]
class LineupArtist extends Model
{
    /** @use HasFactory<LineupArtistFactory> */
    use BelongsToParty, HasFactory, Sortable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
