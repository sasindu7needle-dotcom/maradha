<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Safe to run in production, and to run more than once. */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (StaffRole::cases() as $role) {
            Role::findOrCreate($role->value);
        }
    }
}
