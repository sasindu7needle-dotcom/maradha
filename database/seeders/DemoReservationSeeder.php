<?php

namespace Database\Seeders;

use App\Enums\BookingSource;
use App\Enums\Party;
use App\Enums\PaymentMethod;
use App\Models\Checkin;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 30 invented bookings in every status, spread over the past ten days. Never run
 * in production. Guests use example.com emails and are opted out of messages.
 */
class DemoReservationSeeder extends Seeder
{
    public function run(): void
    {
        if (Reservation::exists()) {
            return; // never mix demo bookings into real or existing ones
        }

        $factory = Reservation::factory();
        $bookings = [
            ...array_fill(0, 12, $factory->paid()),
            ...array_fill(0, 2, $factory->paid(PaymentMethod::Cash)->state(['source' => BookingSource::Manual])),
            $factory->paid(PaymentMethod::Complimentary)->state(['source' => BookingSource::Manual, 'discount' => fn (array $a) => $a['unit_price'] * $a['quantity'], 'total' => 0]),
            ...array_fill(0, 2, $factory),
            ...array_fill(0, 2, $factory->pendingPayment()),
            ...array_fill(0, 4, $factory->expired()),
            ...array_fill(0, 2, $factory->cancelled()),
            ...array_fill(0, 2, $factory->refunded()),
            ...array_fill(0, 3, $factory->draft()),
        ];

        DB::transaction(function () use ($bookings) {
            $types = TicketType::forParty(Party::Christmas)->orderBy('sort')->get();
            $admin = User::where('email', 'admin@maradha.test')->value('id');

            $reservations = collect($bookings)->map(function ($booking, int $i) use ($types, $admin) {
                $draft = $i >= 27;
                // Live holds must be recent; everything else is spread over ten days.
                $at = $i >= 15 && $i < 19 ? now()->subMinutes(2) : now()->subHours(8 * (30 - $i));

                $guest = Guest::factory()->create([
                    'phone_e164' => sprintf('+94770000%03d', $i + 1),
                    'email' => sprintf('demo%02d@example.com', $i + 1),
                    'created_at' => $at,
                ]);

                return $booking->for($guest)->create([
                    ...($draft ? [] : ['ticket_type_id' => $types[$i % $types->count()]->id, 'quantity' => $i % 4 + 1]),
                    'created_by' => $i >= 12 && $i < 15 ? $admin : null,
                    'created_at' => $at,
                ]);
            });

            // Declined cards, including one that then paid on the second try.
            foreach ([$reservations[0], $reservations[19], $reservations[20]] as $reservation) {
                Payment::factory()->failed()->for($reservation)->create(['created_at' => $reservation->created_at]);
            }

            // Arrivals: the first four bookings in full, the next with one guest inside.
            $gatekeeper = User::where('email', 'gate@maradha.test')->value('id');

            foreach ($reservations->take(4) as $reservation) {
                Checkin::factory()->for($reservation->ticket)->create([
                    'user_id' => $gatekeeper,
                    'people_count' => $reservation->quantity,
                ]);
            }

            Checkin::factory()->for($reservations[5]->ticket)->create(['user_id' => $gatekeeper]);
        });
    }
}
