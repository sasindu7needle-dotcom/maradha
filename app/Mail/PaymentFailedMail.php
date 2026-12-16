<?php

namespace App\Mail;

use App\Enums\Party;
use App\Models\Reservation;
use App\Services\EventDetails;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\URL;

/** Sent from the queued SendRetryLink listener, so it isn't queued itself. */
class PaymentFailedMail extends PartyMail
{
    public function __construct(public Reservation $reservation) {}

    protected function party(): Party
    {
        return $this->reservation->event;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your payment didn't go through");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.payment-failed', text: 'mail.payment-failed-text', with: [
            'url' => url(URL::temporarySignedRoute(app(EventDetails::class)->for($this->party())->routeName('reserve.resume'), now()->addDay(), ['reservation' => $this->reservation->public_id], absolute: false)),
        ]);
    }
}
