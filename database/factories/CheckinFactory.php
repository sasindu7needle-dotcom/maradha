<?php

namespace Database\Factories;

use App\Enums\CheckinMethod;
use App\Models\Checkin;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Keeps the ticket's checked_in_count in step.
 *
 * @extends Factory<Checkin>
 */
class CheckinFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'user_id' => User::factory(),
            'gate_name' => 'Main Entrance',
            'people_count' => 1,
            'method' => CheckinMethod::Otp,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(
            fn (Checkin $checkin) => $checkin->ticket->increment('checked_in_count', $checkin->people_count)
        );
    }
}
