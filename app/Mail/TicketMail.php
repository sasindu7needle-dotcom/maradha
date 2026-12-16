<?php

namespace App\Mail;

use App\Enums\Party;
use App\Models\Ticket;
use App\Services\EventDetails;
use App\Services\TicketPdf;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent from the already queued SendTicket job, so it isn't queued itself. */
class TicketMail extends PartyMail
{
    public function __construct(public Ticket $ticket) {}

    protected function party(): Party
    {
        return $this->ticket->reservation->event;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your ticket for '.app(EventDetails::class)->for($this->party())->name().' ('.$this->ticket->reference.')');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.ticket', text: 'mail.ticket-text', with: [
            'url' => app(TicketPdf::class)->downloadUrl($this->ticket),
            'reservation' => $this->ticket->reservation->loadMissing('guest', 'ticketType'),
        ]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $pdf = app(TicketPdf::class);

        return [Attachment::fromData(fn () => $pdf->render($this->ticket), $pdf->filename($this->ticket))->withMime('application/pdf')];
    }
}
