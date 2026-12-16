<?php

namespace App\Models;

use App\Enums\Party;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One payment attempt. Written by the payment services, never from form input. */
#[Guarded(['id'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => PaymentStatus::class,
            'method' => PaymentMethod::class,
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function forParty(Builder $query, Party $party): void
    {
        $query->whereRelation('reservation', 'event', $party);
    }

    /** Money we hold for a booking that isn't paid any more, or never got its seats. */
    #[Scope]
    protected function owedBack(Builder $query): void
    {
        $query->where('status', PaymentStatus::Paid)->where('amount', '>', 0)
            ->whereHas('reservation', fn (Builder $query) => $query->where('status', '!=', ReservationStatus::Paid));
    }

    /** Turned down by the gateway, as opposed to abandoned because the guest changed the booking. */
    public function wasDeclined(): bool
    {
        return $this->status === PaymentStatus::Failed && $this->payload !== null;
    }

    /** @return BelongsTo<Reservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
