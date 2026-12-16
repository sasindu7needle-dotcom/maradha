<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\CheckinMethod;
use App\Enums\MessageStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Checkin;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Models\WhatsappMessage;
use App\Support\Money;
use Carbon\CarbonImmutable;

/** Everything on the admin dashboard, ready for JSON. For the request's party. */
class Stats
{
    public function __construct(private EventDetails $event, private GateActivity $gate) {}

    /** @return array<string, mixed> */
    public function all(): array
    {
        return [
            'cards' => $this->cards(),
            'funnel' => $this->funnel(),
            'charts' => ['sales' => $this->sales(), 'types' => $this->types(), 'arrivals' => $this->arrivals()],
        ];
    }

    /** @return array<string, array{value: string, note: ?string}> */
    private function cards(): array
    {
        $people = $this->gate->totals();
        $taken = (int) Reservation::forParty($this->event->party())->takingSeats()->sum('quantity');
        $capacity = $this->event->capacity();
        $seats = $capacity ?? (int) TicketType::forParty($this->event->party())->where('is_active', true)->sum('quota');
        $today = WhatsappMessage::where('created_at', '>=', today())->toBase()
            ->selectRaw('count(*) as total, coalesce(sum(status in (?, ?)), 0) as arrived, coalesce(sum(status = ?), 0) as failed', [
                MessageStatus::Delivered->value, MessageStatus::Read->value, MessageStatus::Failed->value,
            ])->first();
        $card = fn (int|string $value, ?string $note = null) => ['value' => is_int($value) ? number_format($value) : $value, 'note' => $note];
        // A booking can hold several tickets but gets one QR code: count both, so 2 bookings of 2 + 1 read as 3 tickets.
        $paid = Reservation::forParty($this->event->party())->where('status', ReservationStatus::Paid)->toBase()
            ->selectRaw('count(*) as bookings, coalesce(sum(quantity), 0) as tickets')->first();

        return [
            'Revenue' => $card(Money::format((int) Payment::forParty($this->event->party())->where('status', PaymentStatus::Paid)->sum('amount'))),
            'Paid tickets' => $card((int) $paid->tickets, trans_choice('{1} In 1 booking|[0,*] In :count bookings', (int) $paid->bookings, ['count' => number_format((int) $paid->bookings)]).', '.number_format($people['sold']).' people'),
            'Seats left' => $card(max(0, $seats - $taken), $capacity === null ? 'By ticket quantities: no capacity is set' : 'Of '.number_format($capacity)),
            'People admitted' => $card($people['inside'], 'Of '.number_format($people['sold'])),
            'Bookings started' => $card(Reservation::forParty($this->event->party())->count()),
            'On hold now' => $card(Reservation::forParty($this->event->party())->whereIn('status', [ReservationStatus::Held, ReservationStatus::PendingPayment])->where('hold_expires_at', '>', now())->count()),
            'Failed payments' => $card(Payment::forParty($this->event->party())->where('status', PaymentStatus::Failed)->whereNotNull('payload')->count()),
            // A code belongs to a guest, not a party.
            'Codes sent today' => $card(OtpCode::where('created_at', '>=', today())->count(), 'Both events'),
            'WhatsApp delivered today' => $card($today->total ? round($today->arrived / $today->total * 100).'%' : 'None sent', $today->total ? "{$today->failed} failed of {$today->total}, both events" : null),
        ];
    }

    /** Online bookings by how far they got. @return list<array{label: string, count: int, share: int}> */
    private function funnel(): array
    {
        $online = fn () => Reservation::forParty($this->event->party())->where('source', BookingSource::Online);
        $steps = [
            'Entered a number' => $online()->count(),
            'Entered the code' => $online()->whereNotNull('verified_at')->count(),
            'Filled in details' => $online()->whereNotNull('terms_accepted_at')->count(),
            'Paid' => $online()->whereHas('payments', fn ($query) => $query->whereIn('status', [PaymentStatus::Paid, PaymentStatus::Refunded]))->count(),
        ];
        $first = max(1, reset($steps));

        return array_map(
            fn (string $label, int $count) => ['label' => $label, 'count' => $count, 'share' => min(100, (int) round($count / $first * 100))],
            array_keys($steps), $steps,
        );
    }

    /** Money received on each of the last 14 days. @return array{labels: list<string>, values: list<float>} */
    private function sales(): array
    {
        $byDay = Payment::forParty($this->event->party())->where('status', PaymentStatus::Paid)->where('paid_at', '>=', today()->subDays(13))
            ->selectRaw('date(paid_at) as day, sum(amount) as amount')->groupBy('day')->toBase()->pluck('amount', 'day');

        $days = collect(range(13, 0))->map(fn (int $ago) => today()->subDays($ago));

        return [
            'labels' => $days->map->format('j M')->all(),
            'values' => $days->map(fn ($day) => ($byDay[$day->toDateString()] ?? 0) / 100)->all(),
        ];
    }

    /** @return array{labels: list<string>, values: list<float>} */
    private function types(): array
    {
        $types = TicketType::forParty($this->event->party())->orderBy('sort')->orderBy('id')
            ->withSum(['reservations as revenue' => fn ($query) => $query->where('status', ReservationStatus::Paid)], 'total')->get();

        return ['labels' => $types->pluck('name')->all(), 'values' => $types->map(fn ($type) => (int) $type->revenue / 100)->all()];
    }

    /** People let in per quarter of an hour, on the latest day anyone was. @return array{labels: list<string>, values: list<int>} */
    private function arrivals(): array
    {
        $last = Checkin::forParty($this->event->party())->latest('id')->first()?->created_at;

        if (! $last) {
            return ['labels' => [], 'values' => []];
        }

        // Twelve hours back from the last arrival keeps a night that runs past midnight in one piece.
        $slots = Checkin::forParty($this->event->party())->where('created_at', '>=', $last->copy()->subHours(12))->get(['created_at', 'people_count'])
            ->groupBy(fn (Checkin $checkin) => intdiv($checkin->created_at->timestamp, 900) * 900)
            ->map->sum('people_count');
        $times = range($slots->keys()->min(), $slots->keys()->max(), 900);

        return [
            'labels' => array_map(fn (int $time) => CarbonImmutable::createFromTimestamp($time, config('app.timezone'))->format('g:i A'), $times),
            'values' => array_map(fn (int $time) => $slots[$time] ?? 0, $times),
        ];
    }

    /** Check-ins per gate, for the monitor. @return list<array{gate: string, people: int, checkins: int, overrides: int}> */
    public function gates(): array
    {
        return Checkin::forParty($this->event->party())->selectRaw('gate_name, sum(people_count) as people, count(*) as checkins, sum(method = ?) as overrides', [CheckinMethod::Override->value])
            ->groupBy('gate_name')->orderBy('gate_name')->toBase()->get()
            ->map(fn ($row) => ['gate' => $row->gate_name ?? 'No gate', 'people' => (int) $row->people, 'checkins' => (int) $row->checkins, 'overrides' => (int) $row->overrides])->all();
    }
}
