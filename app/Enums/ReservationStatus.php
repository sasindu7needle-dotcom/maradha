<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Draft = 'draft';                    // verifying phone or filling in details
    case Held = 'held';                      // seats held, not yet at checkout
    case PendingPayment = 'pending_payment'; // at checkout, seats still held
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Expired = 'expired';                // hold ran out before payment

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending payment',
            default => ucfirst($this->value),
        };
    }
}
