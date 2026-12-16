<?php

use App\Enums\OtpChannel;
use App\Enums\ReservationStatus;
use App\Mail\OtpMail;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\Reservation;
use App\Models\TicketType;
use App\Services\BookingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'log',
        'messaging.email_fallback' => true,
        'messaging.otp.max_per_ip_hour' => 100,
        'event.date' => now()->addDays(10)->format('Y-m-d'),
        'event.start_time' => '18:00',
        'event.capacity' => null,
    ]);
    $this->type = TicketType::factory()->create(['name' => 'Standard', 'slug' => 'standard', 'price' => 750_000, 'quota' => 10, 'max_per_booking' => 6]);
});

/** The plain code of the last OTP sent, which the log channel caches for development. */
function lastCode(): string
{
    return Cache::get('dev-otp:'.OtpCode::latest('id')->value('id'));
}

function enterPhone(string $phone = '0771234567', array $extra = [])
{
    return test()->post('/reserve', ['country' => 'LK', 'phone' => $phone, 'ticket' => 'standard', ...$extra]);
}

function verifyPhone(): void
{
    enterPhone()->assertRedirect('/reserve/verify');
    test()->post('/reserve/verify', ['digits' => str_split(lastCode())])->assertRedirect('/reserve/details');
}

function details(array $extra = []): array
{
    return ['name' => 'Nimal Perera', 'email' => 'Nimal@Example.com', 'ticket' => 'standard', 'quantity' => 3, 'terms' => '1', ...$extra];
}

test('a guest can go from phone number to held seats', function () {
    enterPhone('077 123 4567', ['quantity' => 2])->assertRedirect('/reserve/verify');
    $this->get('/reserve/verify')->assertOk()->assertSee('+94 77 123 4567');

    $this->post('/reserve/verify', ['digits' => str_split(lastCode())])->assertRedirect('/reserve/details');
    $this->get('/reserve/details')->assertOk()->assertSee('Standard');

    $this->post('/reserve/details', details([
        'additional_guests' => ['Amara', '', 'Too many', 'Ignored'],
        'special_requests' => 'Nut allergy',
        'whatsapp_opt_in' => '1',
    ]))->assertRedirect('/reserve/payment');

    $reservation = Reservation::sole();
    expect($reservation)
        ->status->toBe(ReservationStatus::Held)
        ->quantity->toBe(3)
        ->total->toBe(2_250_000)
        ->additional_guests->toBe(['Amara'])
        ->and($reservation->hold_expires_at->diffInMinutes(now(), true))->toBeGreaterThan(14)
        ->and($reservation->guest)
        ->phone_e164->toBe('+94771234567')
        ->email->toBe('nimal@example.com')
        ->phone_verified_at->not->toBeNull()
        ->whatsapp_opt_in->toBeTrue()
        ->and($this->type->remaining())->toBe(7);

    $this->get('/reserve/payment')->assertOk()->assertSee('LKR 22,500');
});

test('steps cannot be skipped', function () {
    foreach (['verify', 'details', 'payment'] as $step) {
        $this->get("/reserve/{$step}")->assertRedirect('/reserve');
    }

    enterPhone();
    $this->get('/reserve/details')->assertRedirect('/reserve/verify');
    $this->post('/reserve/details', details())->assertRedirect('/reserve/verify');
    expect(Reservation::sole()->status)->toBe(ReservationStatus::Draft);
});

test('a refresh keeps the place, and change number starts over', function () {
    verifyPhone();
    $this->get('/reserve')->assertRedirect('/reserve/details');

    $this->post('/reserve/restart')->assertRedirect('/reserve');
    $this->get('/reserve')->assertOk();
});

test('phone numbers are checked before anything is sent', function (string $phone) {
    enterPhone($phone)->assertSessionHasErrors('phone');

    expect(OtpCode::count())->toBe(0)->and(Guest::count())->toBe(0);
})->with(['123', 'hello', '0112550136', '0770000', '+1 900 123 4567']);

test('blocked guests cannot book', function () {
    Guest::factory()->blocked()->create(['phone_e164' => '+94771234567']);

    enterPhone()->assertSessionHasErrors('phone');
    expect(OtpCode::count())->toBe(0)->and(Reservation::count())->toBe(0);
});

test('nothing is sent when tickets are sold out', function () {
    $this->type->update(['quota' => 0]);

    $this->get('/reserve')->assertOk()->assertSee('on sale at the moment');
    enterPhone()->assertSessionHasErrors('phone');
    expect(OtpCode::count())->toBe(0);
});

test('seats cannot be oversold', function () {
    Reservation::factory()->for($this->type)->paid()->create(['quantity' => 8]);
    verifyPhone();

    $this->post('/reserve/details', details(['quantity' => 3]))->assertSessionHasErrors(['quantity' => 'Only 2 of this ticket are left.']);
    $this->post('/reserve/details', details(['quantity' => 2]))->assertRedirect('/reserve/payment');
    expect($this->type->remaining())->toBe(0);

    // Holding the last seats must not lock this guest out of their own booking.
    $this->get('/reserve/details')->assertOk()->assertDontSee('sold out while');
    $this->post('/reserve/details', details(['quantity' => 1]))->assertRedirect('/reserve/payment');
    expect($this->type->remaining())->toBe(1);
});

test('venue capacity is shared between ticket types', function () {
    config(['event.capacity' => 10]);
    Reservation::factory()->for(TicketType::factory()->create(['quota' => 50]))->paid()->create(['quantity' => 9]);
    verifyPhone();

    $this->post('/reserve/details', details(['quantity' => 2]))->assertSessionHasErrors('quantity');
});

test('booking rules hold even for a crafted form', function () {
    verifyPhone();
    TicketType::factory()->create(['slug' => 'hidden', 'is_active' => false]);

    $this->post('/reserve/details', details(['quantity' => 7]))->assertSessionHasErrors('quantity');
    $this->post('/reserve/details', details(['ticket' => 'hidden']))->assertSessionHasErrors('ticket');
    $this->post('/reserve/details', details(['terms' => null]))->assertSessionHasErrors('terms');

    $this->post('/reserve/details', details(['quantity' => 1, 'total' => 1, 'unit_price' => 1, 'status' => 'paid']));
    expect(Reservation::sole())->total->toBe(750_000)->status->toBe(ReservationStatus::Held);
});

test('editing a held booking does not extend the hold', function () {
    verifyPhone();
    $this->post('/reserve/details', details());
    $expires = Reservation::sole()->hold_expires_at;

    $this->travel(5)->minutes();
    $this->post('/reserve/details', details(['quantity' => 1]));

    expect(Reservation::sole()->hold_expires_at->eq($expires))->toBeTrue();
});

test('an expired hold is released and can be taken again', function () {
    verifyPhone();
    $this->post('/reserve/details', details());
    $paid = Reservation::factory()->for($this->type)->paid()->create(['quantity' => 1]);

    $this->travel(16)->minutes();
    $this->artisan('holds:release')->expectsOutputToContain('1 expired');

    $reservation = Reservation::firstWhere('verified_at', '!=', null);
    expect($reservation->status)->toBe(ReservationStatus::Expired)
        ->and($paid->refresh()->status)->toBe(ReservationStatus::Paid);

    $this->get('/reserve/payment')->assertRedirect('/reserve/details');
    $this->post('/reserve/details', details())->assertRedirect('/reserve/payment');
    expect($reservation->refresh()->hasLiveHold())->toBeTrue();
});

test('a second booking releases the seats held by the first', function () {
    verifyPhone();
    $this->post('/reserve/details', details(['quantity' => 6]));

    $this->post('/reserve/restart');
    $this->travel(2)->minutes();
    verifyPhone();
    $this->post('/reserve/details', details(['quantity' => 6]))->assertRedirect('/reserve/payment');

    expect($this->type->remaining())->toBe(4);
});

test('knowing a number does not reveal the guest behind it', function () {
    Guest::factory()->create(['phone_e164' => '+94771234567', 'name' => 'Private Person', 'email' => 'private@example.com']);

    enterPhone();
    $this->get('/reserve/verify')->assertDontSee(['Private Person', 'private@example.com']);
    $this->get('/reserve/details')->assertRedirect('/reserve/verify');
});

test('the code can be sent by email to a new guest', function () {
    Mail::fake();
    enterPhone();

    $this->post('/reserve/verify/email', ['email' => 'new@example.com'])->assertSessionHasNoErrors();
    $otp = OtpCode::latest('id')->first();
    expect($otp)->channel->toBe(OtpChannel::Email)->destination->toBe('new@example.com');

    $code = null;
    Mail::assertSent(OtpMail::class, function ($mail) use (&$code) {
        $code = $mail->code;

        return $mail->hasTo('new@example.com') && ! str_contains($mail->envelope()->subject, $mail->code);
    });

    $this->post('/reserve/verify', ['code' => $code])->assertRedirect('/reserve/details');
    expect(Guest::sole())->email_verified_at->not->toBeNull()->phone_verified_at->toBeNull();
});

test('a stranger cannot use their own email to take over a known number', function () {
    Guest::factory()->create(['phone_e164' => '+94771234567', 'email' => 'owner@example.com']);
    enterPhone();

    $this->post('/reserve/verify/email', ['email' => 'stranger@example.com'])->assertSessionHasErrors('email');
    expect(OtpCode::where('channel', 'email')->count())->toBe(0);

    $this->post('/reserve/verify/email', ['email' => 'Owner@example.com'])->assertSessionHasNoErrors();
});

test('email fallback can be switched off', function () {
    config(['messaging.email_fallback' => false]);
    enterPhone();

    $this->get('/reserve/verify')->assertDontSee('by email instead');
    $this->post('/reserve/verify/email', ['email' => 'new@example.com'])->assertNotFound();
});

test('the hold is checked again against a fresh copy of the booking', function () {
    $reservation = Reservation::factory()->for($this->type)->paid()->create();

    app(BookingService::class)->hold($reservation, details());
})->throws(ValidationException::class);

test('entering the same number again within a minute reuses the code already sent', function () {
    enterPhone();
    $this->post('/reserve/restart');
    enterPhone()->assertRedirect('/reserve/verify');

    expect(OtpCode::count())->toBe(1);
    $this->post('/reserve/verify', ['code' => lastCode()])->assertRedirect('/reserve/details');
});

test('everything works by email when WhatsApp is not available', function () {
    Mail::fake();
    config(['messaging.otp_channel' => 'email']);

    $this->get('/reserve')->assertSee('name="email"', false);
    enterPhone()->assertSessionHasErrors('email');
    enterPhone(extra: ['email' => 'guest@example.com'])->assertRedirect('/reserve/verify');
    $this->get('/reserve/verify')->assertSee('guest@example.com')->assertSee('Resend by email')->assertDontSee('on WhatsApp.');

    $this->travel(61)->seconds();
    $this->post('/reserve/verify/resend')->assertSessionHasNoErrors();
    expect(OtpCode::pluck('destination')->unique()->all())->toBe(['guest@example.com']);

    $this->post('/reserve/verify', ['code' => Mail::sent(OtpMail::class)->last()->code])->assertRedirect('/reserve/details');
    $this->post('/reserve/details', details(['email' => 'guest@example.com']))->assertRedirect('/reserve/payment');
});

test('a stranger cannot take over a known number in email-only mode', function () {
    Mail::fake();
    config(['messaging.otp_channel' => 'email']);
    Guest::factory()->create(['phone_e164' => '+94771234567', 'email' => 'owner@example.com']);

    enterPhone(extra: ['email' => 'stranger@example.com'])->assertSessionHasErrors('email');

    Mail::assertNothingSent();
    expect(Reservation::count())->toBe(0);
});
