<?php

namespace App\Mail;

use App\Enums\Party;
use App\Models\Reservation;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent from the already queued SendCancellation job, so it isn't queued itself. */
class BookingCancelledMail extends PartyMail
{
    public function __construct(public Reservation $reservation, public bool $refunded) {}

    protected function party(): Party
    {
        return $this->reservation->event;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->refunded ? 'Your booking was refunded' : 'Your booking was cancelled');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.cancelled', text: 'mail.cancelled-text', with: [
            'reservation' => $this->reservation->loadMissing('guest', 'ticketType', 'ticket'),
        ]);
    }
}
