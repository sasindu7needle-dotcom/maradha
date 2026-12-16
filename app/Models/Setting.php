<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\RecordsChanges;
use App\Services\EventDetails;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An admin override for a key in config/event.php. */
#[Fillable(['event', 'key', 'value'])]
class Setting extends Model
{
    use BelongsToParty, RecordsChanges;

    protected static function booted(): void
    {
        static::saved(fn () => app(EventDetails::class)->refresh());
        static::deleted(fn () => app(EventDetails::class)->refresh());
    }

    protected function recordedAttributes(): array
    {
        return ['event', 'key', 'value'];
    }
}
