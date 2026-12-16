<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * For a realistic paid ticket use Reservation::factory()->paid() instead.
 *
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reservation_id' => Reservation::factory(),
            'admits' => fn (array $attributes) => Reservation::find($attributes['reservation_id'])->quantity,
        ];
    }
}
