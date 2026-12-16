<?php

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('staff land on the area for their role', function (StaffRole $role, string $path) {
    $user = staff($role);

    $this->post('/staff/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect($path);

    $this->assertAuthenticatedAs($user);
})->with([
    [StaffRole::SuperAdmin, '/admin'],
    [StaffRole::Admin, '/admin'],
    [StaffRole::Gatekeeper, '/gate'],
]);

test('a gatekeeper bounced from admin lands at the gate after signing in', function () {
    $user = staff(StaffRole::Gatekeeper);

    $this->get('/admin')->assertRedirect('/staff/login');
    $this->post('/staff/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/gate');
});

test('a wrong password is rejected', function () {
    $this->post('/staff/login', ['email' => staff()->email, 'password' => 'nope'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login locks after five wrong passwords', function () {
    $user = staff();

    foreach (range(1, 5) as $attempt) {
        $this->post('/staff/login', ['email' => $user->email, 'password' => 'nope']);
    }

    $this->post('/staff/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('deactivated staff cannot sign in', function () {
    $user = staff(attributes: ['is_active' => false]);

    $this->post('/staff/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('staff deactivated while signed in are signed out on their next request', function () {
    $user = staff();
    $this->actingAs($user)->get('/admin')->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->get('/admin')->assertRedirect('/staff/login');
    $this->assertGuest();
});

test('nobody can register', function () {
    $this->get('/register')->assertNotFound();
    $this->get('/staff/register')->assertNotFound();
});

test('staff can sign out', function () {
    $this->actingAs(staff())->post('/staff/logout')->assertRedirect('/staff/login');

    $this->assertGuest();
});

test('the reset form does not reveal which emails belong to staff', function () {
    Notification::fake();
    $user = staff();

    $known = $this->post('/staff/forgot-password', ['email' => $user->email]);
    $unknown = $this->post('/staff/forgot-password', ['email' => 'stranger@example.com']);

    $known->assertSessionHasNoErrors();
    $unknown->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

test('a password can be reset with the emailed link', function () {
    Notification::fake();
    $user = staff();
    $this->post('/staff/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user) {
        $this->get('/staff/reset-password/'.$mail->token)->assertOk();

        $this->post('/staff/reset-password', [
            'token' => $mail->token,
            'email' => $user->email,
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertSessionHasNoErrors()->assertRedirect('/staff/login');

        return Hash::check('new-password-1', $user->refresh()->password);
    });
});

test('staff can change their password only with the current one', function () {
    $user = staff();
    $new = ['password' => 'new-password-1', 'password_confirmation' => 'new-password-1'];

    $this->actingAs($user)->put('/staff/password', ['current_password' => 'wrong', ...$new])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password');
    $this->put('/staff/password', ['current_password' => 'password', ...$new])
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password-1', $user->refresh()->password))->toBeTrue();
});

test('staff can edit their profile but not reactivate or restation themselves', function () {
    $user = staff(StaffRole::Gatekeeper, ['gate_name' => 'Lobby']);

    $this->actingAs($user)->get('/staff/profile')->assertOk();
    $this->patch('/staff/profile', ['name' => 'New Name', 'email' => 'new@maradha.test', 'gate_name' => 'VIP'])
        ->assertSessionHasNoErrors();

    expect($user->refresh())
        ->name->toBe('New Name')
        ->email->toBe('new@maradha.test')
        ->gate_name->toBe('Lobby');
});

test('staff:create makes a working account and refuses weak passwords', function () {
    $this->artisan('staff:create')
        ->expectsQuestion('Name', 'Owner')
        ->expectsQuestion('Email', 'owner@maradha.test')
        ->expectsQuestion('Password', 'short')
        ->assertFailed();
    expect(User::count())->toBe(0);

    $this->artisan('staff:create')
        ->expectsQuestion('Name', 'Owner')
        ->expectsQuestion('Email', 'owner@maradha.test')
        ->expectsQuestion('Password', 'a-long-password-1')
        ->assertSuccessful();
    expect(User::sole()->hasRole('super_admin'))->toBeTrue();
});
