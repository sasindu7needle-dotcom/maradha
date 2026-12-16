<?php

namespace App\Models;

use App\Enums\MessageStatus;
use App\Exceptions\MessageFailed;
use Database\Factories\WhatsappMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Throwable;

/** Delivery log of one WhatsApp message. Its payload must never contain an OTP. */
#[Guarded(['id'])]
class WhatsappMessage extends Model
{
    /** @use HasFactory<WhatsappMessageFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => MessageStatus::class,
            'payload' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function markSent(?string $wamid): void
    {
        $this->update(['status' => MessageStatus::Sent, 'wamid' => $wamid, 'sent_at' => now()]);
    }

    public function markFailed(?Throwable $e): void
    {
        $this->update([
            'status' => MessageStatus::Failed,
            'error_code' => $e instanceof MessageFailed ? $e->errorCode : null,
            'error_message' => $e?->getMessage(),
            'failed_at' => now(),
        ]);
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /** The OTP or ticket the message was sent for. */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
