<?php

namespace App\Listeners;

use App\Events\PaymentSucceeded;
use App\Services\TicketDelivery;

class DeliverTicket
{
    public function __construct(private TicketDelivery $delivery) {}

    public function handle(PaymentSucceeded $event): void
    {
        $this->delivery->send($event->reservation->ticket);
    }
}
