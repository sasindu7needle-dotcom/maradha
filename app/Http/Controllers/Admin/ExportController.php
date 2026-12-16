<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Exports\TableExport;
use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Services\EventDetails;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Files with guests' personal data, so every download is recorded. */
class ExportController extends Controller
{
    public function __construct(private EventDetails $event) {}

    public function table(Request $request, string $table, string $format): BinaryFileResponse
    {
        $date = fn (?\DateTimeInterface $date) => $date?->format('Y-m-d H:i');
        $money = fn (int $cents) => $cents / 100;

        $export = match ($table) {
            'reservations' => new TableExport(Reservation::with('guest', 'ticketType', 'ticket')->forParty($this->event->party())->filter($request->query())->orderBy('id'), [
                'Reference' => fn ($r) => $r->ticket?->reference,
                'Status' => fn ($r) => $r->status->label(),
                'Name' => fn ($r) => $r->guest->name,
                'Phone' => fn ($r) => $r->guest->phone_e164,
                'Email' => fn ($r) => $r->guest->email,
                'Ticket' => fn ($r) => $r->ticketType?->name,
                'People' => fn ($r) => $r->quantity,
                'Inside' => fn ($r) => $r->ticket?->checked_in_count ?? 0,
                'Other guests' => fn ($r) => implode(', ', $r->additional_guests ?? []),
                'Requests' => fn ($r) => $r->special_requests,
                'Discount (LKR)' => fn ($r) => $money($r->discount),
                'Total (LKR)' => fn ($r) => $money($r->total),
                'Made by' => fn ($r) => $r->source->value,
                'Booked' => fn ($r) => $date($r->created_at),
            ]),
            'guests' => new TableExport(Guest::forParty($this->event->party())->orderBy('id'), [
                'Name' => fn ($g) => $g->name,
                'Phone' => fn ($g) => $g->phone_e164,
                'Email' => fn ($g) => $g->email,
                'Wants updates' => fn ($g) => $g->whatsapp_opt_in ? 'Yes' : 'No',
                'Blocked' => fn ($g) => $g->is_blocked ? 'Yes' : 'No',
                'Tickets' => fn ($g) => $g->tickets_count,
                'People' => fn ($g) => (int) $g->people,
                'First seen' => fn ($g) => $date($g->created_at),
            ]),
            'checkins' => new TableExport(Checkin::with('ticket.reservation.guest', 'gatekeeper', 'approver')->forParty($this->event->party())->orderBy('id'), [
                'Time' => fn ($c) => $date($c->created_at),
                'Reference' => fn ($c) => $c->ticket->reference,
                'Name' => fn ($c) => $c->ticket->reservation->guest->name,
                'People' => fn ($c) => $c->people_count,
                'Gate' => fn ($c) => $c->gate_name,
                'Gatekeeper' => fn ($c) => $c->gatekeeper->name,
                'Method' => fn ($c) => $c->method->value,
                'Reason' => fn ($c) => $c->override_reason,
                'Allowed by' => fn ($c) => $c->approver?->name,
            ]),
            'payments' => new TableExport(Payment::with('reservation.guest', 'reservation.ticket')->forParty($this->event->party())->orderBy('id'), [
                'Date' => fn ($p) => $date($p->paid_at ?? $p->created_at),
                'Reference' => fn ($p) => $p->reservation->ticket?->reference,
                'Name' => fn ($p) => $p->reservation->guest->name,
                'Amount (LKR)' => fn ($p) => $money($p->amount),
                'Status' => fn ($p) => $p->status->value,
                'Method' => fn ($p) => $p->method->value,
                'Gateway' => fn ($p) => $p->gateway,
                'Gateway reference' => fn ($p) => $p->gateway_ref,
            ]),
        };

        activity()->log("Downloaded {$this->event->party()->label()} {$table} as {$format}");

        return Excel::download($export, "{$this->slug()}-{$table}-".now()->format('Y-m-d-Hi').".{$format}");
    }

    /** For the door, in case phones or the internet fail. */
    public function guestList(): Response
    {
        activity()->log("Downloaded the printed {$this->event->party()->label()} guest list");

        $tickets = Ticket::with('reservation.guest', 'reservation.ticketType')->forParty($this->event->party())->where('status', TicketStatus::Valid)->get()
            ->sortBy(fn (Ticket $ticket) => mb_strtolower((string) $ticket->reservation->guest->name))->values();

        return Pdf::loadView('admin.guest-list-pdf', ['tickets' => $tickets])->setPaper('a4')->download("{$this->slug()}-guest-list-".now()->format('Y-m-d-Hi').'.pdf');
    }

    /** Starts every file name, so the two parties' downloads can't be mixed up. */
    private function slug(): string
    {
        return Str::slug($this->event->party()->label());
    }
}
