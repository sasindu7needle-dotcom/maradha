<?php

namespace App\Listeners;

use App\Enums\MessageStatus;
use App\Events\PaymentFailed;
use App\Mail\PaymentFailedMail;
use App\Models\EmailLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails a link back to the booking. Once per booking, however many cards are declined. */
class SendRetryLink implements ShouldQueue
{
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 60];

    public function handle(PaymentFailed $event): void
    {
        $reservation = $event->payment->reservation;
        $alreadySent = EmailLog::where('mailable', 'PaymentFailedMail')
            ->where('status', MessageStatus::Sent)
            ->whereMorphedTo('related', $reservation)
            ->exists();

        // Also skipped if they have already paid with another card.
        if ($alreadySent || ! $reservation->isOpen() || ! $reservation->guest->email) {
            return;
        }

        Mail::to($reservation->guest->email)->send(new PaymentFailedMail($reservation));
        EmailLog::record($reservation->guest, 'PaymentFailedMail', $reservation, MessageStatus::Sent);
    }

    public function failed(PaymentFailed $event, Throwable $e): void
    {
        $reservation = $event->payment->reservation;

        EmailLog::record($reservation->guest, 'PaymentFailedMail', $reservation, MessageStatus::Failed, $e->getMessage());
    }
}
