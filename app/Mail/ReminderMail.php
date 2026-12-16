<?php

namespace App\Mail;

use App\Enums\Party;
use App\Models\Ticket;
use App\Services\EventDetails;
use App\Services\TicketPdf;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent from the already queued SendReminder job, so it isn't queued itself. */
class ReminderMail extends PartyMail
{
    public function __construct(public Ticket $ticket, public string $when) {}

    protected function party(): Party
    {
        return $this->ticket->reservation->event;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: app(EventDetails::class)->for($this->party())->name()." starts {$this->when}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.reminder', text: 'mail.reminder-text', with: [
            'url' => app(TicketPdf::class)->downloadUrl($this->ticket),
            'guest' => $this->ticket->reservation->guest,
        ]);
    }
}
