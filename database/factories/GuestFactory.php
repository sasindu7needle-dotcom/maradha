<?php

namespace Database\Factories;

use App\Models\Guest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guest> */
class GuestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone_e164' => '+9477'.fake()->unique()->numerify('#######'),
            'phone_verified_at' => now(),
            'email' => fake()->unique()->safeEmail(),
            'whatsapp_opt_in' => false,
        ];
    }

    /** Has entered a phone number but not yet the code. */
    public function unverified(): static
    {
        return $this->state(['name' => null, 'email' => null, 'phone_verified_at' => null]);
    }

    public function blocked(): static
    {
        return $this->state(['is_blocked' => true]);
    }
}
