<?php

namespace App\Enums;

/** A code only works for the purpose it was sent for. */
enum OtpPurpose: string
{
    case Reservation = 'reservation';
    case MyTicket = 'my_ticket';
    case GateCheckin = 'gate_checkin';
}
