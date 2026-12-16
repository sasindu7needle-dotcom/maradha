<?php

namespace Database\Factories;

use App\Enums\Party;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\TicketStatus;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Defaults to a booking with seats on hold.
 *
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guest_id' => Guest::factory(),
            'ticket_type_id' => TicketType::factory(),
            'event' => fn (array $attributes) => TicketType::find($attributes['ticket_type_id'])?->event ?? Party::Christmas,
            'quantity' => 2,
            'unit_price' => fn (array $attributes) => TicketType::find($attributes['ticket_type_id'])->price,
            'total' => fn (array $attributes) => $attributes['unit_price'] * $attributes['quantity'],
            'status' => ReservationStatus::Held,
            'hold_expires_at' => now()->addMinutes(15),
            'verified_at' => now(),
            'terms_accepted_at' => now(),
        ];
    }

    /** Phone number entered, nothing chosen yet. */
    public function draft(): static
    {
        return $this->state([
            'ticket_type_id' => null,
            'quantity' => 1,
            'unit_price' => 0,
            'total' => 0,
            'status' => ReservationStatus::Draft,
            'hold_expires_at' => null,
            'verified_at' => null,
            'terms_accepted_at' => null,
        ]);
    }

    public function pendingPayment(): static
    {
        return $this->state(['status' => ReservationStatus::PendingPayment])
            ->afterCreating(fn (Reservation $reservation) => $this->pay($reservation, PaymentStatus::Pending));
    }

    public function expired(): static
    {
        return $this->state([
            'status' => ReservationStatus::Expired,
            'hold_expires_at' => now()->subMinutes(5),
        ]);
    }

    /** Paid in full, with its payment and ticket. */
    public function paid(PaymentMethod $method = PaymentMethod::Card): static
    {
        return $this->state(['status' => ReservationStatus::Paid, 'hold_expires_at' => null])
            ->afterCreating(function (Reservation $reservation) use ($method) {
                $this->pay($reservation, PaymentStatus::Paid, $method);
                $this->ticket($reservation, TicketStatus::Valid);
            });
    }

    public function cancelled(): static
    {
        return $this->state(['status' => ReservationStatus::Cancelled, 'hold_expires_at' => null]);
    }

    public function refunded(): static
    {
        return $this->state(['status' => ReservationStatus::Refunded, 'hold_expires_at' => null])
            ->afterCreating(function (Reservation $reservation) {
                $this->pay($reservation, PaymentStatus::Refunded);
                $this->ticket($reservation, TicketStatus::Cancelled);
            });
    }

    private function pay(Reservation $reservation, PaymentStatus $status, PaymentMethod $method = PaymentMethod::Card): void
    {
        Payment::factory()->for($reservation)->create([
            'gateway' => $method === PaymentMethod::Card ? 'mock' : 'manual',
            'amount' => $reservation->total,
            'status' => $status,
            'method' => $method,
            'paid_at' => in_array($status, [PaymentStatus::Paid, PaymentStatus::Refunded]) ? $reservation->created_at : null,
            'created_at' => $reservation->created_at,
        ]);
    }

    private function ticket(Reservation $reservation, TicketStatus $status): void
    {
        Ticket::factory()->for($reservation)->create([
            'admits' => $reservation->quantity,
            'status' => $status,
            'created_at' => $reservation->created_at,
        ]);
    }
}
