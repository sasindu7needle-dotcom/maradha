<?php

use App\Enums\StaffRole;

test('visitors are sent to the staff login', function (string $path) {
    $this->get($path)->assertRedirect('/staff/login');
})->with(['/admin', '/gate', '/staff/profile']);

test('each role reaches only its own areas', function (StaffRole $role, int $admin, int $gate) {
    $this->actingAs(staff($role));

    $this->get('/admin')->assertStatus($admin);
    $this->get('/gate')->assertStatus($gate);
})->with([
    [StaffRole::SuperAdmin, 200, 200],
    [StaffRole::Admin, 200, 200],
    [StaffRole::Gatekeeper, 403, 200],
]);
