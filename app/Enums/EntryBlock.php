<?php

namespace App\Enums;

/** Why a ticket can't be used at the gate. Nothing lifts these, not even an override. */
enum EntryBlock: string
{
    case Cancelled = 'cancelled';
    case Unpaid = 'unpaid';
    case TooEarly = 'too_early';
    case Over = 'over';
    case Full = 'full';

    public function title(): string
    {
        return match ($this) {
            self::Cancelled => 'Ticket cancelled',
            self::Unpaid => 'Not paid',
            self::TooEarly => 'Wrong day',
            self::Over => 'The event is over',
            self::Full => 'Already used',
        };
    }

    public function advice(): string
    {
        return match ($this) {
            self::Cancelled => "This booking was cancelled or refunded, so the ticket doesn't work any more.",
            self::Unpaid => "We don't have a payment for this booking.",
            self::TooEarly => 'This ticket is for another day.',
            self::Over => 'Tickets stopped working when the event ended.',
            self::Full => 'Everyone on this ticket is already inside.',
        };
    }
}
