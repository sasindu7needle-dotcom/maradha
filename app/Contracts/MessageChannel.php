<?php

namespace App\Contracts;

use App\Enums\OtpPurpose;
use App\Exceptions\MessageFailed;
use App\Models\Ticket;

/** A way of reaching guests. */
interface MessageChannel
{
    /**
     * @param  string  $to  E.164 phone number, or an email address for the email channel
     * @return string|null the provider's message id, when it has one
     *
     * @throws MessageFailed
     */
    public function sendOtp(string $to, string $code, OtpPurpose $purpose): ?string;

    /**
     * Sends the ticket with its PDF and download link.
     *
     * @throws MessageFailed
     */
    public function sendTicket(Ticket $ticket): ?string;

    /**
     * Reminds a guest that the party is near.
     *
     * @param  string  $when  how it reads after "starts", such as "tomorrow at 6:00 PM"
     *
     * @throws MessageFailed
     */
    public function sendReminder(Ticket $ticket, string $when): ?string;

    /**
     * Sends a pre-approved template.
     *
     * @param  list<array<string, mixed>>  $components
     *
     * @throws MessageFailed
     */
    public function sendTemplate(string $to, string $template, array $components = []): ?string;
}
