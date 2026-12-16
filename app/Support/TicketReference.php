<?php

namespace App\Support;

use App\Enums\Party;
use App\Models\Ticket;

/** Generates references like MRX26-7KQ4-P9ZD, easy to read out at a noisy gate. */
final class TicketReference
{
    /** No 0/O or 1/I, which are easily confused. */
    public const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function generate(Party $party): string
    {
        do {
            $reference = $party->referencePrefix().'-'.self::block().'-'.self::block();
        } while (Ticket::where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * Accepts "mrx26 7kq4 p9zd" or just "7KQ4P9ZD". Null if it can't be a reference.
     *
     * @param  Party  $party  whose prefix to use when none was typed
     */
    public static function normalize(string $input, Party $party = Party::Christmas): ?string
    {
        $prefix = $party->referencePrefix();
        $code = preg_replace('/[^A-Z0-9]/', '', strtoupper($input));

        foreach (Party::cases() as $typed) {
            if (strlen($code) > 8 && str_starts_with($code, $typed->referencePrefix())) {
                $prefix = $typed->referencePrefix();
                $code = substr($code, strlen($prefix));
            }
        }

        return strlen($code) === 8 ? "{$prefix}-".substr($code, 0, 4).'-'.substr($code, 4) : null;
    }

    /**
     * The ticket for what was typed at the gate. The form shows tonight's prefix, so a
     * guest holding a ticket for the other party may have read out only its last part.
     */
    public static function find(string $input, Party $tonight): ?Ticket
    {
        $reference = self::normalize($input, $tonight);

        if ($reference === null) {
            return null;
        }

        return Ticket::firstWhere('reference', $reference) ?? Ticket::whereIn('reference', array_map(
            fn (Party $party) => $party->referencePrefix().substr($reference, -10),
            Party::cases(),
        ))->first();
    }

    private static function block(): string
    {
        $block = '';

        for ($i = 0; $i < 4; $i++) {
            $block .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $block;
    }
}
