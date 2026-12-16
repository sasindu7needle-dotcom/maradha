<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Mail\BookingCancelledMail;
use App\Models\EmailLog;
use App\Models\Reservation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendCancellation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 60];

    public function __construct(public Reservation $reservation, public bool $refunded) {}

    public function handle(): void
    {
        Mail::to($this->reservation->guest->email)->send(new BookingCancelledMail($this->reservation, $this->refunded));
        EmailLog::record($this->reservation->guest, 'BookingCancelledMail', $this->reservation, MessageStatus::Sent);
    }

    public function failed(?Throwable $e): void
    {
        EmailLog::record($this->reservation->guest, 'BookingCancelledMail', $this->reservation, MessageStatus::Failed, $e?->getMessage());
    }
}
