<?php

namespace App\Models;

use App\Enums\CheckinMethod;
use App\Enums\Party;
use Database\Factories\CheckinFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** People let in on a ticket. A record of fact: rows are added, never changed. */
#[Guarded(['id'])]
class Checkin extends Model
{
    /** @use HasFactory<CheckinFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'people_count' => 'integer',
            'method' => CheckinMethod::class,
        ];
    }

    #[Scope]
    protected function forParty(Builder $query, Party $party): void
    {
        $query->whereRelation('ticket.reservation', 'event', $party);
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function gatekeeper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The admin who allowed an override. @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
