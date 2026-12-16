<?php

namespace App\Models\Concerns;

use App\Enums\Party;
use App\Services\EventDetails;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * For records of one party, in the `event` column. Nothing is filtered by itself:
 * every list must say forParty(), and code that has a record uses that record's party.
 */
trait BelongsToParty
{
    protected static function bootBelongsToParty(): void
    {
        static::creating(fn (self $record) => $record->event ??= app(EventDetails::class)->party());
    }

    protected function initializeBelongsToParty(): void
    {
        $this->mergeCasts(['event' => Party::class]);
    }

    #[Scope]
    protected function forParty(Builder $query, Party $party): void
    {
        $query->where($this->qualifyColumn('event'), $party);
    }
}
