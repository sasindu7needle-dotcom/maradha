<?php

namespace App\Enums;

/** Emails only ever reach Sent or Failed; WhatsApp reports the rest. */
enum MessageStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    /** Order of progress. A late "failed" never overrides a message that arrived. */
    public function rank(): int
    {
        return match ($this) {
            self::Queued => 0,
            self::Sent => 1,
            self::Failed => 2,
            self::Delivered => 3,
            self::Read => 4,
        };
    }
}
