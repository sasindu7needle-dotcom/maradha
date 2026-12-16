<?php

use App\Enums\CheckinMethod;
use App\Enums\MessageStatus;
use App\Enums\OtpChannel;
use App\Enums\OtpPurpose;
use App\Enums\ReservationStatus;
use App\Enums\StaffRole;
use App\Enums\TicketStatus;
use App\Mail\OtpMail;
use App\Models\Checkin;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Support\TicketReference;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'log',
        'messaging.email_fallback' => true,
        'messaging.otp.max_per_ip_hour' => 5,
        'event.date' => '2026-12-24',
        'event.start_time' => '18:00',
        'event.end_time' => '01:00',
        'event.gate_any_day' => false,
    ]);
    $this->travelTo('2026-12-24 19:00:00');
    $this->gatekeeper = staff(StaffRole::Gatekeeper, ['gate_name' => 'Main Entrance']);
    $this->ticket = gateTicket(3);
    $this->actingAs($this->gatekeeper);
});

function gateTicket(int $people = 1, array $guest = []): Ticket
{
    return Reservation::factory()->for(Guest::factory()->create($guest))->for(TicketType::factory())->paid()->create(['quantity' => $people])->ticket;
}

function at(string $path, ?Ticket $ticket = null): string
{
    return '/gate/t/'.($ticket ?? test()->ticket)->token.$path;
}

/** Sends the guest a code and returns it. */
function gateCode(?Ticket $ticket = null): string
{
    test()->post(at('/code', $ticket))->assertSessionHasNoErrors();

    return Cache::get('dev-otp:'.OtpCode::latest('id')->value('id'));
}

function admit(int $people, string $code, ?Ticket $ticket = null)
{
    return test()->postJson(at('/admit', $ticket), ['people' => $people, 'code' => $code]);
}

function adminWithPin(string $pin = '482913', array $attributes = []): User
{
    return staff(StaffRole::Admin, ['override_pin' => $pin, ...$attributes]);
}

test('a guest is let in with the code from their phone', function () {
    $this->post('/gate/lookup', ['reference' => $this->ticket->reference])->assertRedirect(at(''));
    $this->get(at(''))->assertOk()
        ->assertSee($this->ticket->reservation->guest->name)
        ->assertSee($this->ticket->reservation->guest->maskedPhone())
        ->assertDontSee($this->ticket->reservation->guest->phone_e164)
        ->assertSee('Send code on WhatsApp');

    $code = gateCode();
    $this->get(at(''))->assertSee('Check and let in')->assertSee('Sent on WhatsApp');
    $url = admit(3, $code)->assertOk()->json('url');
    $this->get($url)->assertOk()->assertSee('Allow entry')->assertSee('3 people');

    expect(Checkin::sole())
        ->method->toBe(CheckinMethod::Otp)->people_count->toBe(3)->gate_name->toBe('Main Entrance')
        ->user_id->toBe($this->gatekeeper->id)->ip->toBe('127.0.0.1')->approved_by->toBeNull()
        ->and($this->ticket->fresh()->checked_in_count)->toBe(3);
});

test('the forms work without scripts', function () {
    $this->post(at('/admit'), ['people' => 3, 'code' => gateCode()])->assertRedirect('/gate/admitted/'.Checkin::sole()->id);
});

test('a used ticket is refused, with who let them in and when', function () {
    admit(3, gateCode())->assertOk();

    $this->get(at(''))->assertOk()->assertSee('Do not let in')->assertSee('Already used')
        ->assertSee($this->gatekeeper->name)->assertSee('7:00 PM');
    admit(1, '123456')->assertUnprocessable()->assertJsonValidationErrors('blocked');
    $this->postJson(at('/code'))->assertConflict();
    expect(Checkin::count())->toBe(1);
});

test('a group can arrive in parts, each with a new code', function () {
    $code = gateCode();
    admit(4, $code)->assertJsonValidationErrors('people');
    admit(0, $code)->assertJsonValidationErrors('people');
    admit(1, $code)->assertOk();
    admit(1, $code)->assertJsonValidationErrors('code');

    $this->get(at(''))->assertOk()->assertSee('1 inside');
    admit(3, gateCode())->assertJsonValidationErrors('people');
    $this->travel(31)->seconds();
    admit(2, gateCode())->assertOk();
    expect($this->ticket->fresh()->checked_in_count)->toBe(3);
});

test('wrong codes are refused and lock after five', function () {
    $code = gateCode();
    $wrong = $code === '111111' ? '222222' : '111111';

    foreach (range(1, 5) as $_) {
        admit(1, $wrong)->assertJsonValidationErrors('code');
    }
    admit(1, $code)->assertJsonValidationErrors('code');
    expect(Checkin::count())->toBe(0);
});

test('codes from booking or my ticket do not work at the gate', function (OtpPurpose $purpose) {
    OtpCode::create(['guest_id' => $this->ticket->reservation->guest_id, 'destination' => 'x', 'channel' => OtpChannel::Log, 'purpose' => $purpose, 'code_hash' => '135790', 'expires_at' => now()->addMinutes(9)]);

    admit(1, '135790')->assertJsonValidationErrors('code');
})->with([OtpPurpose::Reservation, OtpPurpose::MyTicket]);

test('codes stop working after five minutes', function () {
    $code = gateCode();
    $this->travel(6)->minutes();

    admit(1, $code)->assertJsonValidationErrors('code');
});

test('tickets that are not good are blocked, even with an override', function (ReservationStatus $status, TicketStatus $ticket, string $title) {
    $this->ticket->reservation->forceFill(['status' => $status])->save();
    $this->ticket->update(['status' => $ticket]);
    $this->actingAs(staff(StaffRole::SuperAdmin));

    $this->get(at(''))->assertOk()->assertSee('Do not let in')->assertSee($title);
    $this->postJson(at('/override'), ['people' => 1, 'reason' => 'Says they paid'])->assertJsonValidationErrors('blocked');
    expect(Checkin::count())->toBe(0);
})->with([
    [ReservationStatus::PendingPayment, TicketStatus::Valid, 'Not paid'],
    [ReservationStatus::Cancelled, TicketStatus::Valid, 'Ticket cancelled'],
    [ReservationStatus::Refunded, TicketStatus::Cancelled, 'Ticket cancelled'],
    [ReservationStatus::Paid, TicketStatus::Cancelled, 'Ticket cancelled'],
]);

test('tickets work on the day only, until the party ends', function (string $time, ?string $title) {
    $this->travelTo($time);

    $response = $this->get(at(''))->assertOk();
    $title ? $response->assertSee($title) : $response->assertSee('Send code');
})->with([
    ['2026-12-23 23:59:00', 'Wrong day'],
    ['2026-12-24 00:01:00', null],
    ['2026-12-25 00:59:00', null],
    ['2026-12-25 01:01:00', 'The event is over'],
]);

test('practising on another day is never possible in production', function () {
    config(['event.gate_any_day' => true]);
    $this->travelTo('2026-12-20 12:00:00');
    $this->get(at(''))->assertSee('Send code');

    app()->detectEnvironment(fn () => 'production');
    config(['messaging.otp_channel' => 'whatsapp']);
    $this->get(at(''))->assertSee('Wrong day');
});

test('unknown tickets and references are refused', function () {
    $this->get('/gate/t/0b7f4c9e-0000-4000-8000-000000000000')->assertNotFound()->assertSee('Not a valid ticket');
    $this->post('/gate/lookup', ['reference' => 'ZZZZ-ZZZZ'])->assertSessionHasErrors('reference');
    $this->post('/gate/lookup', ['reference' => '123'])->assertSessionHasErrors('reference');
});

test('references can be typed in many ways', function (string $input, ?string $expected) {
    expect(TicketReference::normalize($input))->toBe($expected);
})->with([
    ['mrx26 7kq4 p9zd', 'MRX26-7KQ4-P9ZD'],
    ['7KQ4P9ZD', 'MRX26-7KQ4-P9ZD'],
    ['MRX2-6ABC', 'MRX26-MRX2-6ABC'],
    ['7KQ4', null],
    ['', null],
]);

test('reference guessing is slowed down', function () {
    foreach (range(1, 30) as $_) {
        $this->post('/gate/lookup', ['reference' => 'ZZZZZZZZ']);
    }

    $this->post('/gate/lookup', ['reference' => 'ZZZZZZZZ'])->assertTooManyRequests();
    $this->get(at(''))->assertOk(); // scanning still works
});

test('one internet address can check in many guests', function () {
    foreach (range(1, 8) as $_) {
        $ticket = gateTicket();
        admit(1, gateCode($ticket), $ticket)->assertOk();
    }
});

test('the code can go by email when WhatsApp fails', function () {
    Mail::fake();
    config(['messaging.otp_channel' => 'whatsapp', 'messaging.whatsapp.phone_number_id' => '5', 'messaging.whatsapp.access_token' => 't']);
    Http::fake(['*' => Http::response(['error' => ['code' => 131026, 'message' => 'Undeliverable']], 400)]);

    $this->post(at('/code'));
    Http::assertSent(fn ($request) => $request['template']['name'] === 'maradha_gate_otp');
    $this->getJson(at('/code/status'))->assertJson(['status' => 'failed']);

    $this->post(at('/code'), ['email' => '1'])->assertSessionHasNoErrors();
    Mail::assertSent(OtpMail::class, fn ($mail) => $mail->hasTo($this->ticket->reservation->guest->email));
    $this->getJson(at('/code/status'))->assertJson(['status' => 'sent'])->assertDontSee($this->ticket->reservation->guest->email);
});

test('delivery updates from WhatsApp reach the gate', function (MessageStatus $status) {
    gateCode();
    OtpCode::latest('id')->first()->whatsappMessage->update(['status' => $status]);

    $this->getJson(at('/code/status'))->assertJson(['status' => $status->value]);
})->with([MessageStatus::Delivered, MessageStatus::Read]);

test('an override by a gatekeeper needs an admin PIN and a reason', function () {
    $admin = adminWithPin('482913');
    $form = ['people' => 2, 'reason' => 'Phone is dead, ID checked'];

    $this->postJson(at('/override'), $form)->assertJsonValidationErrors('pin');
    $this->postJson(at('/override'), [...$form, 'pin' => '000001'])->assertJsonValidationErrors('pin');
    $this->postJson(at('/override'), ['people' => 2, 'pin' => '482913'])->assertJsonValidationErrors('reason');
    expect(Checkin::count())->toBe(0);

    $this->postJson(at('/override'), [...$form, 'pin' => '482913'])->assertOk();
    expect(Checkin::sole())->method->toBe(CheckinMethod::Override)->override_reason->toBe('Phone is dead, ID checked')
        ->approved_by->toBe($admin->id)->user_id->toBe($this->gatekeeper->id);
});

test('admins override without a PIN, but still with a reason', function () {
    $this->actingAs($admin = staff(StaffRole::Admin));

    $this->get(at(''))->assertDontSee('Admin PIN');
    $this->postJson(at('/override'), ['people' => 1])->assertJsonValidationErrors('reason');
    $this->postJson(at('/override'), ['people' => 1, 'reason' => 'VIP, known to us'])->assertOk();
    expect(Checkin::sole()->approved_by)->toBe($admin->id);
});

test('PINs of people who are no longer admins do not work', function () {
    adminWithPin('482913', ['is_active' => false]);
    staff(StaffRole::Gatekeeper, ['override_pin' => '482913']);

    $this->postJson(at('/override'), ['people' => 1, 'reason' => 'No phone', 'pin' => '482913'])->assertJsonValidationErrors('pin');
});

test('PIN guessing locks', function () {
    adminWithPin('482913');
    $form = ['people' => 1, 'reason' => 'No phone with them'];

    foreach (range(1, 5) as $i) {
        $this->postJson(at('/override'), [...$form, 'pin' => "10000{$i}"])->assertJsonValidationErrors('pin');
    }
    $this->postJson(at('/override'), [...$form, 'pin' => '482913'])->assertJsonValidationErrors('pin');
    expect(Checkin::count())->toBe(0);
});

test('only admins can set a PIN, with their password', function () {
    $this->put('/staff/pin', ['pin' => '482913', 'pin_password' => 'password'])->assertForbidden();

    $this->actingAs($admin = staff(StaffRole::Admin));
    $this->get('/staff/profile')->assertSee('Gate PIN');
    $this->put('/staff/pin', ['pin' => '482913', 'pin_password' => 'wrong'])->assertSessionHasErrorsIn('updatePin', 'pin_password');
    $this->put('/staff/pin', ['pin' => '111111', 'pin_password' => 'password'])->assertSessionHasErrorsIn('updatePin', 'pin');
    $this->put('/staff/pin', ['pin' => '482913', 'pin_password' => 'password'])->assertSessionHasNoErrors();

    expect(Hash::check('482913', $admin->fresh()->override_pin))->toBeTrue()
        ->and(json_encode(DB::table('activity_log')->get()))->not->toContain('override_pin');
});

test('the first screen counts people and shows this gate only', function () {
    admit(2, gateCode())->assertOk();
    $elsewhere = gateTicket(4);
    Checkin::factory()->for($elsewhere)->create(['gate_name' => 'Back Door', 'people_count' => 1]);
    gateTicket(5)->update(['status' => TicketStatus::Cancelled]);

    foreach (['/gate', '/gate/activity'] as $path) {
        $this->get($path)->assertOk()->assertSeeText('3 of 7 guests are inside')
            ->assertSee($this->ticket->reservation->guest->name)->assertDontSee($elsewhere->reservation->guest->name);
    }
});

test('an old green screen cannot be shown again', function () {
    $url = admit(1, gateCode())->json('url');
    $this->travel(3)->minutes();

    $this->get($url)->assertRedirect(at(''));
});

test('the gate needs a gate login', function () {
    auth()->logout();

    $this->get(at(''))->assertRedirect('/staff/login');
    $this->postJson(at('/admit'), ['people' => 1, 'code' => '123456'])->assertUnauthorized();
});
