<?php

namespace Database\Factories;

use App\Models\LineupArtist;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LineupArtist> */
class LineupArtistFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->name(), 'role' => 'DJ'];
    }
}
