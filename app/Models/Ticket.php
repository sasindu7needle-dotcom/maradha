<?php

namespace App\Models;

use App\Enums\Party;
use App\Enums\TicketStatus;
use App\Support\TicketReference;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Admits one booking. Written by the ticket service, never from form input. */
#[Guarded(['id'])]
#[Hidden(['token'])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, HasVersion4Uuids;

    protected $attributes = [
        'status' => TicketStatus::Valid->value,
        'checked_in_count' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(fn (Ticket $ticket) => $ticket->reference ??= TicketReference::generate($ticket->reservation->event));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'admits' => 'integer',
            'checked_in_count' => 'integer',
            'status' => TicketStatus::class,
            'emailed_at' => 'datetime',
            'day_reminder_at' => 'datetime',
            'hours_reminder_at' => 'datetime',
        ];
    }

    public function uniqueIds(): array
    {
        return ['token'];
    }

    #[Scope]
    protected function forParty(Builder $query, Party $party): void
    {
        $query->whereRelation('reservation', 'event', $party);
    }

    public function remainingEntries(): int
    {
        return $this->admits - $this->checked_in_count;
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** @return HasMany<Checkin, $this> */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }
}
