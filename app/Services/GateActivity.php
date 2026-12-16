<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Checkin;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** The live figures on the gate's first screen, for the request's party. */
class GateActivity
{
    public function __construct(private EventDetails $event) {}

    /** @return array{inside: int, sold: int} people, not bookings */
    public function totals(): array
    {
        $totals = Ticket::forParty($this->event->party())->where('status', TicketStatus::Valid)
            ->selectRaw('coalesce(sum(checked_in_count), 0) as inside, coalesce(sum(admits), 0) as sold')
            ->toBase()->first();

        return ['inside' => (int) $totals->inside, 'sold' => (int) $totals->sold];
    }

    /** @return Collection<int, Checkin> the last ten at this person's gate */
    public function recent(User $staff): Collection
    {
        return Checkin::with('ticket.reservation.guest')
            ->forParty($this->event->party())
            ->where('gate_name', $staff->gate_name)
            ->latest('id')->limit(10)->get();
    }
}
