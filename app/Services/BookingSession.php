<?php

namespace App\Services;

use App\Enums\Party;
use App\Enums\ReservationStatus;
use App\Models\Reservation;

/**
 * Remembers which booking this browser is making, so a refresh loses nothing. Each
 * party has its own, so a guest can be booking both at once.
 * Only the booking's random public id is kept, in the server-side session.
 */
class BookingSession
{
    public function __construct(private EventDetails $event) {}

    public function current(): ?Reservation
    {
        $id = session($this->key($this->event->party()));

        // A booking the hotel has cancelled is over: the guest can start a new one.
        return $id ? Reservation::with(['guest', 'ticketType'])
            ->forParty($this->event->party())
            ->whereNotIn('status', [ReservationStatus::Cancelled, ReservationStatus::Refunded])
            ->firstWhere('public_id', $id) : null;
    }

    public function start(Reservation $reservation): void
    {
        session([$this->key($reservation->event) => $reservation->public_id]);
    }

    public function forget(): void
    {
        session()->forget($this->key($this->event->party()));
    }

    /** The step this booking has reached, as a route name. Earlier steps stay open, later ones don't. */
    public function route(?Reservation $reservation): string
    {
        return match (true) {
            $reservation === null => 'reserve',
            $reservation->verified_at === null => 'reserve.verify',
            $reservation->status === ReservationStatus::Paid => 'reserve.ticket',
            $reservation->hasLiveHold() => 'reserve.payment',
            default => 'reserve.details',
        };
    }

    private function key(Party $party): string
    {
        return $party === Party::Christmas ? 'booking' : "booking-{$party->value}";
    }
}
