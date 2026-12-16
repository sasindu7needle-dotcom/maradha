<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\RecordsChanges;
use App\Models\Concerns\Sortable;
use Database\Factories\TicketTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'event', 'name', 'slug', 'description', 'perks', 'price', 'quota', 'max_per_booking',
    'sale_starts_at', 'sale_ends_at', 'is_active', 'sort',
])]
class TicketType extends Model
{
    /** @use HasFactory<TicketTypeFactory> */
    use BelongsToParty, HasFactory, RecordsChanges, Sortable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'perks' => 'array',
            'price' => 'integer',
            'quota' => 'integer',
            'max_per_booking' => 'integer',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Seats still available. For display only: when booking, call this inside a
     * transaction after locking the row with lockForUpdate().
     */
    public function remaining(): int
    {
        return max(0, $this->quota - (int) $this->reservations()->takingSeats()->sum('quantity'));
    }

    /** Active and inside its sale window. Doesn't check remaining seats. */
    public function isOnSale(): bool
    {
        return $this->is_active
            && ($this->sale_starts_at === null || $this->sale_starts_at->isPast())
            && ($this->sale_ends_at === null || $this->sale_ends_at->isFuture());
    }

    protected function recordedAttributes(): array
    {
        return $this->getFillable();
    }
}
