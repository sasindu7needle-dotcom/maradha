<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\OtpChannel;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\TicketStatus;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\PromoCode;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The steps of a booking up to the point of payment. */
class BookingService
{
    public function __construct(private Availability $availability, private EventDetails $event) {}

    /** Step 1: a phone number has been entered, but nothing about it is proven yet. */
    public function start(string $phone, ?TicketType $type, int $quantity): Reservation
    {
        $guest = Guest::firstWhere('phone_e164', $phone)
            ?? tap(new Guest)->forceFill(['phone_e164' => $phone]);

        if ($guest->is_blocked) {
            throw ValidationException::withMessages([
                'phone' => "We can't take an online booking for this number. Please contact the hotel.",
            ]);
        }

        $guest->save();

        $reservation = new Reservation;
        $reservation->forceFill([
            'event' => $type->event ?? $this->event->party(),
            'guest_id' => $guest->id,
            'ticket_type_id' => $type?->id,
            'quantity' => $type ? min($quantity, $type->max_per_booking) : 1,
        ])->save();

        return $reservation;
    }

    /**
     * Anyone can type someone else's number. If it already belongs to a known guest,
     * only their own address may receive the code, or a stranger could take it over.
     *
     * @throws ValidationException
     */
    public function ensureEmailMayVerify(Guest $guest, string $email): void
    {
        if (($guest->phone_verified_at || $guest->email_verified_at) && mb_strtolower((string) $guest->email) !== $email) {
            throw ValidationException::withMessages([
                'email' => "We can't send the code to that address. Use the email from your earlier booking, or contact the hotel.",
            ]);
        }
    }

    /** Step 2: the code was right. */
    public function markVerified(Reservation $reservation, OtpCode $otp): void
    {
        $reservation->forceFill(['verified_at' => now(), 'verified_by' => $otp->channel])->save();

        // An emailed code proves the email address, not the phone number.
        $reservation->guest->forceFill($otp->channel === OtpChannel::Email
            ? ['email' => $otp->destination, 'email_verified_at' => now()]
            : ['phone_verified_at' => now()])->save();
    }

    /**
     * Step 3: saves the details and holds the seats.
     *
     * @param  array<string, mixed>  $details  validated input from DetailsRequest
     *
     * @throws ValidationException when the seats are no longer available
     */
    public function hold(Reservation $reservation, array $details): Reservation
    {
        return DB::transaction(function () use ($reservation, $details) {
            // Everyone booking queues here. Every type is locked, always in the same
            // order, because a party's capacity is shared between its types.
            $types = TicketType::orderBy('id')->lockForUpdate()->get();
            $reservation = Reservation::lockForUpdate()->with('guest')->findOrFail($reservation->id);

            if (! $reservation->isOpen()) {
                throw ValidationException::withMessages(['ticket' => 'This booking can no longer be changed.']);
            }

            $guest = $reservation->guest;

            // One guest can't tie up seats with several unfinished bookings for the same party.
            $guest->reservations()
                ->forParty($reservation->event)
                ->whereKeyNot($reservation->id)
                ->where('status', ReservationStatus::Held)
                ->get()
                ->each(fn (Reservation $other) => $other->forceFill(['status' => ReservationStatus::Expired])->save());

            $type = $types->where('event', $reservation->event)->firstWhere('slug', $details['ticket']);
            $quantity = (int) $details['quantity'];
            $this->ensureSeats($type, $quantity, $reservation);

            $promo = $this->promo($details['promo_code'] ?? null, $reservation);
            $subtotal = $type->price * $quantity;
            $discount = $promo?->discountOn($subtotal) ?? 0;

            if ($discount >= $subtotal && $discount > 0) {
                throw ValidationException::withMessages(['promo_code' => "That code can't be used for this booking."]);
            }

            $guest->fill([
                'name' => $details['name'],
                'email' => $details['email'],
                'whatsapp_opt_in' => $details['whatsapp_opt_in'],
            ]);

            if (filled($details['nic'] ?? null)) {
                $guest->nic = $details['nic'];
            }

            if ($guest->isDirty('email')) {
                $guest->email_verified_at = null;
            }

            $guest->save();

            // A checkout left open in another tab was for the old details.
            $reservation->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Failed]);

            $reservation->forceFill([
                'ticket_type_id' => $type->id,
                'quantity' => $quantity,
                'additional_guests' => $details['additional_guests'] ?: null,
                'special_requests' => $details['special_requests'] ?? null,
                'unit_price' => $type->price,
                'promo_code_id' => $promo?->id,
                'discount' => $discount,
                'total' => $subtotal - $discount,
                'terms_accepted_at' => now(),
                // Editing the details doesn't buy extra time on a running hold.
                'hold_expires_at' => $reservation->hasLiveHold()
                    ? $reservation->hold_expires_at
                    : now()->addMinutes(config('booking.hold_minutes')),
                'status' => ReservationStatus::Held,
            ])->save();

            return $reservation;
        });
    }

    /** Gives back the seats of holds that ran out. Returns how many were released. */
    public function releaseExpiredHolds(): int
    {
        $released = 0;

        Reservation::whereIn('status', [ReservationStatus::Held, ReservationStatus::PendingPayment])
            ->where('hold_expires_at', '<=', now())
            ->pluck('id')
            ->each(function (int $id) use (&$released) {
                DB::transaction(function () use ($id, &$released) {
                    $reservation = Reservation::lockForUpdate()->find($id);

                    // It may have been paid or renewed since the list was read.
                    if ($reservation->isOpen() && $reservation->hold_expires_at?->isPast()) {
                        $reservation->forceFill(['status' => ReservationStatus::Expired])->save();
                        $released++;
                    }
                });
            });

        return $released;
    }

    /**
     * Seats this booking could take. Only reliable inside a transaction that has
     * locked the ticket types first.
     */
    public function seatsLeft(TicketType $type, Reservation $reservation): int
    {
        $others = fn ($query) => $query->whereKeyNot($reservation->id)->takingSeats();
        $left = $type->quota - (int) $others($type->reservations())->sum('quantity');

        $capacity = $this->event->for($type->event)->capacity();

        return $capacity === null
            ? $left
            : min($left, $capacity - (int) $others(Reservation::forParty($type->event))->sum('quantity'));
    }

    /** Turns a booking into a paid one with a ticket. Same locking rule as seatsLeft(). */
    public function confirm(Reservation $reservation): Ticket
    {
        $reservation->forceFill(['status' => ReservationStatus::Paid, 'hold_expires_at' => null])->save();

        return $reservation->ticket()->create(['admits' => $reservation->quantity]);
    }

    /**
     * A booking made by staff, paid on the spot or free. It needs real seats, but works
     * while online sales are closed and ignores the limit per booking.
     *
     * @param  array<string, mixed>  $details  validated input from ManualBookingRequest
     *
     * @throws ValidationException when there aren't enough seats
     */
    public function createManual(array $details, User $staff): Ticket
    {
        return DB::transaction(function () use ($details, $staff) {
            $type = TicketType::orderBy('id')->lockForUpdate()->get()->firstOrFail('id', (int) $details['ticket_type_id']);

            $guest = ($details['phone_e164'] ? Guest::where('phone_e164', $details['phone_e164'])->first() : null) ?? new Guest;
            $guest->forceFill(array_filter(['phone_e164' => $details['phone_e164'], 'name' => $details['name'], 'email' => $details['email'] ?? null]));

            if ($guest->isDirty('email')) {
                $guest->email_verified_at = null;
            }

            $guest->save();

            $quantity = (int) $details['quantity'];
            $method = PaymentMethod::from($details['method']);
            $subtotal = $type->price * $quantity;
            $free = $method === PaymentMethod::Complimentary;

            $reservation = new Reservation;
            $reservation->forceFill([
                'event' => $type->event,
                'guest_id' => $guest->id,
                'ticket_type_id' => $type->id,
                'quantity' => $quantity,
                'additional_guests' => ($details['additional_guests'] ?? null) ?: null,
                'special_requests' => $details['special_requests'] ?? null,
                'unit_price' => $type->price,
                'discount' => $free ? $subtotal : 0,
                'total' => $free ? 0 : $subtotal,
                'source' => BookingSource::Manual,
                'created_by' => $staff->id,
            ])->save();

            $left = $this->seatsLeft($type, $reservation);

            if ($quantity > $left) {
                throw ValidationException::withMessages(['quantity' => 'Only '.max(0, $left).' seats are left for this ticket. Raise its quantity or the capacity first.']);
            }

            $reservation->payments()->create([
                'gateway' => 'manual',
                'amount' => $reservation->total,
                'currency' => config('event.currency'),
                'status' => PaymentStatus::Paid,
                'method' => $method,
                'paid_at' => now(),
            ]);

            return $this->confirm($reservation);
        });
    }

    /**
     * Ends a booking and its ticket, and frees the seats. A refund also marks the
     * payment as returned: sending the money back is done with the bank or gateway.
     */
    public function cancel(Reservation $reservation, bool $refunded = false): Reservation
    {
        return DB::transaction(function () use ($reservation, $refunded) {
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $paid = $reservation->payments()->where('status', PaymentStatus::Paid)->lockForUpdate()->get();
            $possible = $refunded
                ? $paid->isNotEmpty() && $reservation->status !== ReservationStatus::Refunded
                : ! in_array($reservation->status, [ReservationStatus::Cancelled, ReservationStatus::Refunded], true);

            if (! $possible) {
                throw ValidationException::withMessages(['booking' => $refunded ? 'There is no payment to refund on this booking.' : 'This booking is already cancelled.']);
            }

            if ($refunded) {
                $paid->each->update(['status' => PaymentStatus::Refunded]);
            }

            // If the guest is at the checkout right now, a late payment is returned automatically.
            $reservation->payments()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Failed]);
            $reservation->forceFill([
                'status' => $refunded ? ReservationStatus::Refunded : ReservationStatus::Cancelled,
                'hold_expires_at' => null,
            ])->save();
            $reservation->ticket()->lockForUpdate()->first()?->update(['status' => TicketStatus::Cancelled]);

            return $reservation;
        });
    }

    /**
     * Removes a booking for good, for clearing out tests: its payments, ticket, check-ins
     * and notes, and the guest too when they have no other booking in either party.
     *
     * @throws ValidationException when it holds real money that hasn't been marked as refunded
     */
    public function delete(Reservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            // The usual lock order, so this can't deadlock with a payment settling.
            TicketType::orderBy('id')->lockForUpdate()->get();
            $reservation = Reservation::lockForUpdate()->findOrFail($reservation->id);
            $payments = $reservation->payments()->lockForUpdate()->get();

            // Pretend checkout money is not real. Anything else must be paid back first.
            if ($payments->contains(fn ($payment) => $payment->status === PaymentStatus::Paid && $payment->amount > 0 && $payment->gateway !== 'mock')) {
                throw ValidationException::withMessages(['booking' => 'This booking holds real money. Pay the guest back and mark it as refunded first.']);
            }

            if ($ticket = $reservation->ticket()->lockForUpdate()->first()) {
                $ticket->checkins()->delete();
                $ticket->delete();
            }

            $reservation->payments()->delete();
            $reservation->notes()->delete();
            $guest = $reservation->guest;
            $reservation->delete();

            if ($guest && ! $guest->reservations()->exists()) {
                $guest->delete();
            }
        });
    }

    /** Runs inside hold()'s transaction: the locked ticket types make uses of a code queue up too. */
    private function promo(?string $code, Reservation $reservation): ?PromoCode
    {
        if (blank($code) || ! config('booking.promo_codes')) {
            return null;
        }

        $promo = PromoCode::forParty($reservation->event)->firstWhere('code', mb_strtoupper(trim($code)));

        if (! $promo?->isUsable($reservation)) {
            throw ValidationException::withMessages(['promo_code' => "That code isn't valid or has been used up."]);
        }

        return $promo;
    }

    /** Must run inside hold()'s transaction, after the ticket types are locked. */
    private function ensureSeats(?TicketType $type, int $quantity, Reservation $reservation): void
    {
        $left = $type ? $this->seatsLeft($type, $reservation) : 0;

        if (! $type?->is_active || $this->availability->state($type, $left) !== 'available') {
            throw ValidationException::withMessages(['ticket' => 'That ticket is no longer available. Please choose another.']);
        }

        if ($quantity > $type->max_per_booking) {
            throw ValidationException::withMessages(['quantity' => "You can book up to {$type->max_per_booking} of this ticket at a time."]);
        }

        if ($quantity > $left) {
            throw ValidationException::withMessages(['quantity' => "Only {$left} of this ticket ".($left === 1 ? 'is' : 'are').' left.']);
        }
    }
}
