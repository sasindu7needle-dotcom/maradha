<?php

namespace App\Services;

use App\Enums\MessageStatus;
use App\Enums\OtpChannel;
use App\Jobs\SendReminder;
use App\Jobs\SendTicket;
use App\Messaging\ChannelFactory;
use App\Models\Ticket;
use App\Models\WhatsappMessage;

/** Sends a ticket to its guest, after payment or again when an admin asks. */
class TicketDelivery
{
    public function __construct(private ChannelFactory $channels) {}

    public function send(Ticket $ticket): void
    {
        $this->sendOnWhatsApp($ticket);
        $this->sendByEmail($ticket);
    }

    public function sendOnWhatsApp(Ticket $ticket): void
    {
        $guest = $ticket->reservation->guest;

        if ($this->channels->emailOnly() || ! $guest->phone_e164) {
            return;
        }

        SendTicket::dispatch($ticket, $this->channels->default(), $this->record($ticket, 'ticket', 'ticket'));
    }

    /**
     * Sends a reminder on WhatsApp and by email.
     *
     * @param  string  $kind  names this reminder in the logs, so it goes out once
     */
    public function remind(Ticket $ticket, string $kind, string $when): void
    {
        $guest = $ticket->reservation->guest;

        if ($guest->phone_e164 && ! $this->channels->emailOnly()) {
            SendReminder::dispatch($ticket, $this->channels->default(), $this->record($ticket, $kind, 'reminder'), $when);
        }

        if ($guest->email) {
            SendReminder::dispatch($ticket, OtpChannel::Email, null, $when);
        }
    }

    private function record(Ticket $ticket, string $purpose, string $template): WhatsappMessage
    {
        $guest = $ticket->reservation->guest;
        $message = new WhatsappMessage([
            'guest_id' => $guest->id,
            'phone_e164' => $guest->phone_e164,
            'template' => $ticket->reservation->event->template($template),
            'purpose' => $purpose,
            'status' => MessageStatus::Queued,
        ]);
        $message->related()->associate($ticket)->save();

        return $message;
    }

    public function sendByEmail(Ticket $ticket): void
    {
        if ($ticket->reservation->guest->email) {
            SendTicket::dispatch($ticket, OtpChannel::Email);
        }
    }
}
