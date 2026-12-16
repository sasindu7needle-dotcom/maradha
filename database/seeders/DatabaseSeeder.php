<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/** Safe to run again: only the demo logins are reset, nothing else is overwritten. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, FaqSeeder::class]);

        Artisan::call('gallery:import', outputBuffer: $this->command?->getOutput());

        // Sample prices, bookings and "password" logins must never reach production.
        if (! app()->isProduction()) {
            $this->call([
                DemoStaffSeeder::class,
                SampleTicketTypeSeeder::class,
                DemoReservationSeeder::class,
            ]);
        }
    }
}
