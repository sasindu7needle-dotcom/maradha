<?php

namespace Database\Factories;

use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TicketType> */
class TicketTypeFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => str($name)->slug(),
            'price' => 500_000,
            'quota' => 100,
            'max_per_booking' => 6,
            'is_active' => true,
        ];
    }
}
