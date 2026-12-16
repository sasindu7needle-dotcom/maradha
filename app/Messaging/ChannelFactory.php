<?php

namespace App\Messaging;

use App\Contracts\MessageChannel;
use App\Enums\OtpChannel;
use App\Services\EventDetails;

/** Turns a channel name into the class that sends. Add new providers here. */
class ChannelFactory
{
    public function __construct(private EventDetails $settings) {}

    public function make(OtpChannel $channel): MessageChannel
    {
        return app(match ($channel) {
            OtpChannel::WhatsApp => WhatsAppCloudChannel::class,
            OtpChannel::Email => EmailChannel::class,
            OtpChannel::Log => LogChannel::class,
        });
    }

    /** WhatsApp isn't available at all, so every code goes by email. */
    public function emailOnly(): bool
    {
        return $this->default() === OtpChannel::Email;
    }

    public function default(): OtpChannel
    {
        // Admin > Settings can switch between WhatsApp and email without a deployment.
        return OtpChannel::from($this->settings->get('otp_channel', config('messaging.otp_channel')));
    }

    /** May a guest ask for a code by email when WhatsApp doesn't reach them? */
    public function emailFallback(): bool
    {
        return $this->settings->flag('email_fallback', config('messaging.email_fallback'));
    }
}
