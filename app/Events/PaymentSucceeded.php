<?php

namespace App\Events;

use App\Models\Reservation;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A booking is paid and its ticket exists. Fired once per booking, after the commit. */
class PaymentSucceeded
{
    use Dispatchable, SerializesModels;

    public function __construct(public Reservation $reservation) {}
}
