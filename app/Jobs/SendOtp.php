<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Enums\OtpChannel;
use App\Enums\Party;
use App\Exceptions\MessageFailed;
use App\Messaging\ChannelFactory;
use App\Models\EmailLog;
use App\Models\OtpCode;
use App\Services\EventDetails;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Delivers one code. The job is encrypted because it carries the plain code,
 * which would otherwise sit readable in the jobs table.
 */
class SendOtp implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> Short waits: the guest is watching the screen. */
    public array $backoff = [5, 15];

    /** The party named in an emailed code. */
    public ?Party $party = null;

    public function __construct(public OtpCode $otp, private string $code)
    {
        $this->party = app(EventDetails::class)->party();
        $this->onQueue('otp');
    }

    public function handle(ChannelFactory $channels, EventDetails $event): void
    {
        // Replaced by a newer code, or too old to be useful after a queue delay.
        if ($this->otp->consumed_at || $this->otp->expires_at->isPast()) {
            return;
        }

        try {
            $id = $event->during($this->party ?? Party::Christmas, fn () => $channels->make($this->otp->channel)
                ->sendOtp($this->otp->destination, $this->code, $this->otp->purpose));
        } catch (MessageFailed $e) {
            if ($e->permanent) {
                $this->fail($e);

                return;
            }

            throw $e; // retried by the queue
        }

        if ($this->otp->channel === OtpChannel::Email) {
            $this->logEmail(MessageStatus::Sent);

            return;
        }

        $this->otp->whatsappMessage?->markSent($id);
    }

    /** Runs once, after the last try or a permanent error. */
    public function failed(?Throwable $e): void
    {
        if ($this->otp->channel === OtpChannel::Email) {
            $this->logEmail(MessageStatus::Failed, $e?->getMessage());

            return;
        }

        $this->otp->whatsappMessage?->markFailed($e);
    }

    private function logEmail(MessageStatus $status, ?string $error = null): void
    {
        EmailLog::record($this->otp->guest, 'OtpMail', $this->otp, $status, $error, $this->otp->destination);
    }
}
