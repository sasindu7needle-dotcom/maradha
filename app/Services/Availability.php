<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\TicketType;
use Illuminate\Support\Collection;

/**
 * What the public site shows about this party's ticket sales. Display only: the booking
 * service re-checks seats with the rows locked.
 */
class Availability
{
    public function __construct(private EventDetails $event) {}

    /**
     * State is one of: available, sold_out, upcoming, closed.
     *
     * @return array{left: int, types: array<string, array{state: string, left: int}>}
     */
    public function snapshot(): array
    {
        $types = $this->types();
        $capacityLeft = $this->capacityLeft();

        $result = $types->mapWithKeys(function (TicketType $type) use ($capacityLeft) {
            $left = max(0, $type->quota - (int) $type->seats_taken);
            $left = $capacityLeft === null ? $left : min($left, $capacityLeft);

            return [$type->slug => ['state' => $this->state($type, $left), 'left' => $left]];
        });

        $left = $result->where('state', 'available')->sum('left');

        return [
            'left' => $capacityLeft === null ? $left : min($left, $capacityLeft),
            'types' => $result->all(),
        ];
    }

    /** Seats left in the venue across all ticket types, or null if no capacity is set. */
    private function capacityLeft(): ?int
    {
        $capacity = $this->event->capacity();

        return $capacity === null
            ? null
            : max(0, $capacity - (int) Reservation::forParty($this->event->party())->takingSeats()->sum('quantity'));
    }

    /** Whether a ticket type can be bought now, given the seats left. */
    public function state(TicketType $type, int $left): string
    {
        $event = $this->event->for($type->event);

        return match (true) {
            ! $event->flag('sales_open', true),
            (bool) $event->startsAt()?->isPast() => 'closed',
            (bool) $type->sale_starts_at?->isFuture() => 'upcoming',
            (bool) $type->sale_ends_at?->isPast() => 'closed',
            $left === 0 => 'sold_out',
            default => 'available',
        };
    }

    /** @return Collection<int, TicketType> */
    private function types(): Collection
    {
        return TicketType::forParty($this->event->party())->visible()
            ->withSum(['reservations as seats_taken' => fn ($query) => $query->takingSeats()], 'quantity')
            ->get();
    }
}
