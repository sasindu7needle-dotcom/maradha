<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\OtpChannel;
use App\Enums\ReservationStatus;
use App\Models\Concerns\BelongsToParty;
use App\Models\Concerns\RecordsChanges;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One booking, from the first phone number entry to the final ticket.
 *
 * Only what a guest types is fillable. Status, prices and holds are set by the
 * booking services, so a crafted form can't change them.
 */
#[Fillable(['quantity', 'additional_guests', 'special_requests'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use BelongsToParty, HasFactory, HasVersion4Uuids, RecordsChanges;

    protected $attributes = [
        'status' => ReservationStatus::Draft->value,
        'source' => BookingSource::Online->value,
        'quantity' => 1,
        'unit_price' => 0,
        'discount' => 0,
        'total' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'status' => ReservationStatus::class,
            'source' => BookingSource::class,
            'verified_at' => 'datetime',
            'verified_by' => OtpChannel::class,
            'hold_expires_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'additional_guests' => 'array',
        ];
    }

    /** The UUID is a public identifier beside the normal id. */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /** Bookings that use up capacity: paid, or held with time left on the hold. */
    #[Scope]
    protected function takingSeats(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('status', ReservationStatus::Paid)
            ->orWhere(fn (Builder $query) => $query
                ->whereIn('status', [ReservationStatus::Held, ReservationStatus::PendingPayment])
                ->where('hold_expires_at', '>', now())));
    }

    /**
     * The admin list's search box and filters. Unknown values are ignored.
     *
     * @param  array<string, mixed>  $filters
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $text = trim((string) ($filters['q'] ?? ''));
        $digits = ltrim(preg_replace('/\D/', '', $text), '0');
        $code = preg_replace('/[^a-z0-9]/i', '', $text);

        $query
            ->when($text !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                // References are found with or without their dashes.
                ->when(strlen($code) >= 3, fn (Builder $query) => $query->whereHas('ticket', fn (Builder $query) => $query->whereRaw("REPLACE(reference, '-', '') LIKE ?", ["%{$code}%"])))
                ->orWhereHas('guest', fn (Builder $query) => $query
                    ->where('name', 'like', '%'.addcslashes($text, '%_\\').'%')
                    ->orWhere('email', 'like', '%'.addcslashes($text, '%_\\').'%')
                    // "077 123 4567" finds +94771234567.
                    ->when(strlen($digits) >= 4 && ! preg_match('/[a-z]/i', $text), fn (Builder $query) => $query->orWhere('phone_e164', 'like', "%{$digits}%")))))
            ->when(ReservationStatus::tryFrom((string) ($filters['status'] ?? '')), fn (Builder $query, ReservationStatus $status) => $query->where('status', $status))
            ->when((int) ($filters['type'] ?? 0), fn (Builder $query, int $type) => $query->where('ticket_type_id', $type))
            ->when(strtotime((string) ($filters['date'] ?? '')), fn (Builder $query, int $date) => $query->whereDate('reservations.created_at', date('Y-m-d', $date)))
            ->when(($filters['inside'] ?? '') === 'yes', fn (Builder $query) => $query->whereHas('ticket', fn (Builder $query) => $query->where('checked_in_count', '>', 0)))
            ->when(($filters['inside'] ?? '') === 'no', fn (Builder $query) => $query->whereHas('ticket', fn (Builder $query) => $query->where('checked_in_count', 0)));
    }

    /** Seats are being kept for this booking right now. */
    public function hasLiveHold(): bool
    {
        return in_array($this->status, [ReservationStatus::Held, ReservationStatus::PendingPayment], true)
            && $this->hold_expires_at?->isFuture();
    }

    /** Not finished: the guest can still change it or start its hold again. */
    public function isOpen(): bool
    {
        return in_array($this->status, [
            ReservationStatus::Draft, ReservationStatus::Held, ReservationStatus::PendingPayment, ReservationStatus::Expired,
        ], true);
    }

    /** @return BelongsTo<Guest, $this> */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /** @return BelongsTo<TicketType, $this> */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    /** @return BelongsTo<PromoCode, $this> */
    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    /** The admin who made a manual booking. @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<Ticket, $this> */
    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class);
    }

    /** @return HasMany<ReservationNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ReservationNote::class);
    }

    protected function recordedAttributes(): array
    {
        return ['status', 'ticket_type_id', 'quantity', 'total'];
    }
}
