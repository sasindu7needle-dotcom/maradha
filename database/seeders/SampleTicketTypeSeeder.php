<?php

namespace Database\Seeders;

use App\Enums\Party;
use App\Models\TicketType;
use Illuminate\Database\Seeder;

/** Invented prices and quotas for each party, for development, labelled as samples. Never run in production. */
class SampleTicketTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['Early Bird', 500_000, 50, 6],
            ['Standard', 750_000, 150, 6],
            ['VIP Table', 1_500_000, 40, 10],
        ];

        foreach (Party::cases() as $party) {
            foreach ($types as $sort => [$name, $price, $quota, $max]) {
                TicketType::firstOrCreate(['event' => $party, 'slug' => str($name)->slug()], [
                    'name' => $name,
                    'description' => 'Sample ticket: price and details to be confirmed.',
                    'perks' => ['Sample perk to be confirmed'],
                    'price' => $price,
                    'quota' => $quota,
                    'max_per_booking' => $max,
                    'sort' => $sort,
                ]);
            }
        }
    }
}
