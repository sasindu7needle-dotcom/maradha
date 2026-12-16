<?php

namespace App\Jobs;

use App\Contracts\MessageChannel;
use App\Enums\MessageStatus;
use App\Enums\OtpChannel;
use App\Enums\TicketStatus;
use App\Exceptions\MessageFailed;
use App\Messaging\ChannelFactory;
use App\Models\EmailLog;
use App\Models\Ticket;
use App\Models\WhatsappMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Sends one ticket over one channel. WhatsApp and email run apart, so neither can block the other. */
class SendTicket implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 60];

    public function __construct(public Ticket $ticket, public OtpChannel $channel, public ?WhatsappMessage $message = null) {}

    public function handle(ChannelFactory $channels): void
    {
        if ($this->ticket->status !== TicketStatus::Valid) {
            $this->message?->delete(); // cancelled while waiting in the queue

            return;
        }

        try {
            $id = $this->deliver($channels->make($this->channel));
        } catch (MessageFailed $e) {
            if ($e->permanent) {
                $this->fail($e);

                return;
            }

            throw $e; // retried by the queue
        }

        if ($this->channel === OtpChannel::Email) {
            $this->logEmail(MessageStatus::Sent);
        } else {
            $this->message?->markSent($id);
        }
    }

    /** The message itself. SendReminder changes only this and the name in the log. */
    protected function deliver(MessageChannel $channel): ?string
    {
        $id = $channel->sendTicket($this->ticket);

        if ($this->channel === OtpChannel::Email) {
            $this->ticket->update(['emailed_at' => now()]);
        }

        return $id;
    }

    protected function emailName(): string
    {
        return 'TicketMail';
    }

    /** Runs once, after the last try or a permanent error. */
    public function failed(?Throwable $e): void
    {
        $this->channel === OtpChannel::Email
            ? $this->logEmail(MessageStatus::Failed, $e?->getMessage())
            : $this->message?->markFailed($e);
    }

    private function logEmail(MessageStatus $status, ?string $error = null): void
    {
        EmailLog::record($this->ticket->reservation->guest, $this->emailName(), $this->ticket, $status, $error);
    }
}
