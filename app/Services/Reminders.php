<?php

namespace App\Services;

use App\Enums\Party;
use App\Enums\TicketStatus;
use App\Models\Ticket;

/** Messages one day and three hours before each party, to guests who asked for updates. */
class Reminders
{
    public function __construct(private EventDetails $event, private TicketDelivery $delivery) {}

    /** Returns how many guests were reminded. Safe to run as often as you like. */
    public function sendDue(): int
    {
        return array_sum(array_map($this->sendDueFor(...), Party::cases()));
    }

    private function sendDueFor(Party $party): int
    {
        $event = $this->event->for($party);
        $start = $event->startsAt();

        if (! $start || ! $event->flag('reminders_enabled', true)) {
            return 0;
        }

        $hours = now()->diffInHours($start, false);
        $time = $start->format('g:i A');

        // Each has a window, so a server that was down for an hour still catches up,
        // but nobody is told "tomorrow" on the day itself.
        return match (true) {
            $hours > 12 && $hours <= 24 => $this->remind($party, 'day_reminder_at', 'reminder_day', ($start->isToday() ? 'today' : 'tomorrow')." at {$time}"),
            $hours > 1 && $hours <= 3 => $this->remind($party, 'hours_reminder_at', 'reminder_hours', "today at {$time}"),
            default => 0,
        };
    }

    private function remind(Party $party, string $column, string $kind, string $when): int
    {
        $sent = 0;

        Ticket::with('reservation.guest')
            ->forParty($party)
            ->where('status', TicketStatus::Valid)
            ->whereNull($column)
            ->where('checked_in_count', 0)
            ->whereHas('reservation.guest', fn ($query) => $query->where('whatsapp_opt_in', true))
            ->eachById(function (Ticket $ticket) use ($column, $kind, $when, &$sent) {
                // Only the run that claims the ticket sends the message.
                if (Ticket::whereKey($ticket->id)->whereNull($column)->update([$column => now()])) {
                    $this->delivery->remind($ticket, $kind, $when);
                    $sent++;
                }
            });

        return $sent;
    }
}
