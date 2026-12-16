<?php

namespace App\Services;

use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\URL;

/** Draws tickets, and makes the links and QR codes that lead to them. */
class TicketPdf
{
    public function __construct(private EventDetails $event) {}

    /** The PDF file's contents. */
    public function render(Ticket $ticket): string
    {
        $ticket->loadMissing('reservation.guest', 'reservation.ticketType');

        return $this->event->during($ticket->reservation->event, fn () => Pdf::setOption(['isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->loadView('tickets.pdf', ['ticket' => $ticket, 'qr' => $this->qr($ticket, 'png')])
            ->setPaper('a5')
            ->output());
    }

    public function filename(Ticket $ticket): string
    {
        return "MaRadha-Ticket-{$ticket->reference}.pdf";
    }

    /**
     * A signed link that works without signing in, until the event is over. The host
     * isn't part of the signature, so it survives proxies and domain changes.
     */
    public function downloadUrl(Ticket $ticket): string
    {
        return url(URL::temporarySignedRoute('tickets.download', $this->event->for($ticket->reservation->event)->ticketsValidUntil(), ['ticket' => $ticket->token], absolute: false));
    }

    /** The QR code as a data URI. It holds a random token and nothing about the guest. */
    public function qr(Ticket $ticket, string $format = 'svg'): string
    {
        return (new Builder(
            writer: $format === 'svg' ? new SvgWriter : new PngWriter,
            data: url("/gate/t/{$ticket->token}"),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 480,
            margin: 12,
        ))->build()->getDataUri();
    }

    public function calendarUrl(Ticket $ticket): ?string
    {
        $event = $this->event->for($ticket->reservation->event);
        $start = $event->startsAt();

        if (! $start) {
            return null;
        }

        $utc = fn ($time) => $time->utc()->format('Ymd\THis\Z');

        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $event->name().' at '.$event->get('venue_short'),
            'dates' => $utc($start).'/'.$utc($event->endsAt() ?? $start),
            'location' => $event->get('venue'),
            'details' => "Your ticket reference is {$ticket->reference}.",
        ]);
    }
}
