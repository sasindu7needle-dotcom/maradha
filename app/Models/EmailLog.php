<?php

namespace App\Models;

use App\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Delivery log of one email to a guest. */
#[Guarded(['id'])]
class EmailLog extends Model
{
    /** Notes that an email was sent, queued or failed. */
    public static function record(Guest $guest, string $mailable, Model $related, MessageStatus $status, ?string $error = null, ?string $recipient = null): self
    {
        $log = new self([
            'guest_id' => $guest->id,
            'recipient' => $recipient ?? $guest->email,
            'mailable' => $mailable,
            'status' => $status,
            'error' => $error,
            'sent_at' => $status === MessageStatus::Sent ? now() : null,
        ]);
        $log->related()->associate($related)->save();

        return $log;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
