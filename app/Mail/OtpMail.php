<?php

namespace App\Mail;

use App\Enums\OtpPurpose;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent from the already queued SendOtp job, so it isn't queued itself. */
class OtpMail extends Mailable
{
    public function __construct(public string $code, public OtpPurpose $purpose) {}

    public function envelope(): Envelope
    {
        // The code stays out of the subject, which shows on lock screens and in logs.
        return new Envelope(subject: match ($this->purpose) {
            OtpPurpose::GateCheckin => 'Your entry code for tonight',
            OtpPurpose::MyTicket => 'Your MaRadha ticket code',
            default => 'Your MaRadha booking code',
        });
    }

    public function content(): Content
    {
        return new Content(view: 'mail.otp', text: 'mail.otp-text', with: [
            'minutes' => config("messaging.otp.{$this->purpose->value}.ttl_minutes"),
        ]);
    }
}
