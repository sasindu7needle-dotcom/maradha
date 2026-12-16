<?php

namespace App\Support;

/** Money is stored and calculated as whole cents, never floats. */
final class Money
{
    public static function format(int $cents): string
    {
        return config('event.currency').' '.number_format(intdiv($cents, 100)).($cents % 100 ? sprintf('.%02d', $cents % 100) : '');
    }

    /** "7500.50" from a form becomes 750050, without going through a float. */
    public static function fromRupees(string|int $rupees): int
    {
        [$whole, $cents] = [...explode('.', (string) $rupees), '0'];

        return (int) $whole * 100 + (int) str_pad($cents, 2, '0');
    }
}
