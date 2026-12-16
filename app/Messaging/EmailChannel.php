<?php

namespace App\Messaging;

use App\Contracts\MessageChannel;
use App\Enums\OtpPurpose;
use App\Exceptions\MessageFailed;
use App\Mail\OtpMail;
use App\Mail\ReminderMail;
use App\Mail\TicketMail;
use App\Models\Ticket;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** The fallback when a guest can't be reached on WhatsApp. */
class EmailChannel implements MessageChannel
{
    public function sendOtp(string $to, string $code, OtpPurpose $purpose): ?string
    {
        return $this->send($to, new OtpMail($code, $purpose));
    }

    public function sendTicket(Ticket $ticket): ?string
    {
        return $this->send($ticket->reservation->guest->email, new TicketMail($ticket));
    }

    public function sendReminder(Ticket $ticket, string $when): ?string
    {
        return $this->send($ticket->reservation->guest->email, new ReminderMail($ticket, $when));
    }

    public function sendTemplate(string $to, string $template, array $components = []): ?string
    {
        throw new LogicException('Email has its own Mailables and does not use WhatsApp templates.');
    }

    private function send(string $to, Mailable $mail): null
    {
        try {
            Mail::to($to)->send($mail);
        } catch (TransportExceptionInterface $e) {
            throw new MessageFailed($e->getMessage(), permanent: false, errorCode: 'smtp');
        }

        return null;
    }
}
