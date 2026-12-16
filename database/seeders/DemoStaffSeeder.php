<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Well-known test logins. Only DatabaseSeeder calls this, and never in production. */
class DemoStaffSeeder extends Seeder
{
    public function run(): void
    {
        $this->staff('Super Admin', 'admin@maradha.test', StaffRole::SuperAdmin);
        $this->staff('Event Admin', 'manager@maradha.test', StaffRole::Admin);
        $this->staff('Gate Keeper', 'gate@maradha.test', StaffRole::Gatekeeper, 'Main Entrance');
    }

    private function staff(string $name, string $email, StaffRole $role, ?string $gate = null): void
    {
        $user = User::firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $name,
            'password' => 'password',
            'gate_name' => $gate,
            'override_pin' => $role === StaffRole::Gatekeeper ? null : '246810',
            'is_active' => true,
        ])->save();

        $user->syncRoles($role->value);
    }
}
