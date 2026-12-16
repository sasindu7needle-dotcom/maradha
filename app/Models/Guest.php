<?php

namespace App\Models;

use App\Enums\Party;
use App\Enums\ReservationStatus;
use App\Models\Concerns\RecordsChanges;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/** Someone attending or booking. Identified by phone number, with no password. */
#[Fillable(['name', 'email', 'nic', 'whatsapp_opt_in'])]
#[Hidden(['nic'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory, RecordsChanges;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'nic' => 'encrypted',
            'whatsapp_opt_in' => 'boolean',
            'is_blocked' => 'boolean',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** @return HasManyThrough<Ticket, Reservation, $this> */
    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, Reservation::class);
    }

    /** @return HasMany<OtpCode, $this> */
    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    /** @return HasMany<WhatsappMessage, $this> */
    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    /** @return HasMany<EmailLog, $this> */
    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    /**
     * Guests with a booking for this party, and how many bookings, tickets and paid seats
     * they have for it. Someone who books both parties is one guest, and appears in both lists.
     */
    #[Scope]
    protected function forParty(Builder $query, Party $party): void
    {
        $query->whereRelation('reservations', 'event', $party)->withCount([
            'reservations' => fn (Builder $query) => $query->where('reservations.event', $party),
            'tickets' => fn (Builder $query) => $query->where('reservations.event', $party),
        ])->withSum([
            // One ticket can admit a whole group.
            'reservations as people' => fn (Builder $query) => $query->where('reservations.event', $party)->where('status', ReservationStatus::Paid),
        ], 'quantity');
    }

    /** +94771234567 becomes "+94 77 *** **67". */
    public function maskedPhone(): ?string
    {
        $phone = $this->phone_e164;

        return $phone ? substr($phone, 0, 3).' '.substr($phone, 3, 2).' *** **'.substr($phone, -2) : null;
    }

    /** The NIC is left out on purpose: it must not be copied into the audit log. */
    protected function recordedAttributes(): array
    {
        return ['name', 'email', 'phone_e164', 'is_blocked'];
    }
}
