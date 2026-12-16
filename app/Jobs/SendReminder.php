<?php

namespace App\Jobs;

use App\Contracts\MessageChannel;
use App\Enums\OtpChannel;
use App\Models\Ticket;
use App\Models\WhatsappMessage;

class SendReminder extends SendTicket
{
    public function __construct(Ticket $ticket, OtpChannel $channel, ?WhatsappMessage $message, public string $when)
    {
        parent::__construct($ticket, $channel, $message);
    }

    protected function deliver(MessageChannel $channel): ?string
    {
        return $channel->sendReminder($this->ticket, $this->when);
    }

    protected function emailName(): string
    {
        return 'ReminderMail';
    }
}
