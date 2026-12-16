<?php

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    // Feature tests check behaviour, so they don't need a front-end build.
    ->beforeEach(fn () => $this->withoutVite())
    ->in('Feature');

/** A saved staff member with the given role. Their password is "password". */
function staff(StaffRole $role = StaffRole::Admin, array $attributes = []): User
{
    $user = User::factory()->create();
    $user->forceFill($attributes)->save();

    return $user->assignRole(Role::findOrCreate($role->value))->refresh();
}
