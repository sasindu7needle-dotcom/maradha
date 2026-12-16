<?php

namespace App\Messaging;

use App\Contracts\MessageChannel;
use App\Enums\OtpPurpose;
use App\Models\Ticket;
use App\Services\TicketPdf;
use Illuminate\Support\Facades\Log;
use LogicException;

/** Development only: writes messages, codes included, to storage/logs/whatsapp.log. */
class LogChannel implements MessageChannel
{
    public function __construct()
    {
        if (app()->isProduction() && ! config('messaging.show_on_page')) {
            throw new LogicException('OTP_CHANNEL=log cannot be used in production. Set it to whatsapp or email.');
        }
    }

    public function sendOtp(string $to, string $code, OtpPurpose $purpose): ?string
    {
        Log::channel('whatsapp')->info("OTP {$code} for {$to} ({$purpose->value})");

        return null;
    }

    public function sendTicket(Ticket $ticket): ?string
    {
        Log::channel('whatsapp')->info("Ticket {$ticket->reference} for {$ticket->reservation->guest->phone_e164}: ".app(TicketPdf::class)->downloadUrl($ticket));

        return null;
    }

    public function sendReminder(Ticket $ticket, string $when): ?string
    {
        Log::channel('whatsapp')->info("Reminder for {$ticket->reference}: starts {$when}");

        return null;
    }

    public function sendTemplate(string $to, string $template, array $components = []): ?string
    {
        Log::channel('whatsapp')->info("Template {$template} to {$to}", $components);

        return null;
    }
}
