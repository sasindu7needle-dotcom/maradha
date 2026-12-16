<?php

use App\Mail\OtpMail;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\Reservation;
use App\Models\TicketType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'log',
        'messaging.email_fallback' => true,
        'messaging.otp.max_per_ip_hour' => 100,
        'event.date' => now()->addDays(10)->format('Y-m-d'),
        'event.start_time' => '18:00',
    ]);
    $this->guest = Guest::factory()->create(['phone_e164' => '+94771234567', 'email' => 'nimal@example.com']);
    $this->ticket = Reservation::factory()->for($this->guest)->for(TicketType::factory())->paid()->create()->ticket;
});

function findTicket(string $phone)
{
    return test()->post('/my-ticket', ['country' => 'LK', 'phone' => $phone]);
}

function ticketCode(): string
{
    return Cache::get('dev-otp:'.OtpCode::latest('id')->value('id'));
}

test('a guest finds their tickets with a code', function () {
    $other = Reservation::factory()->for(TicketType::factory())->paid()->create()->ticket;

    $this->get('/my-ticket')->assertOk()->assertSee('Find my ticket');
    findTicket('077 123 4567')->assertRedirect('/my-ticket/code');
    $this->get('/my-ticket/code')->assertOk()->assertDontSee($this->guest->name)->assertDontSee('nimal@');
    $this->get('/my-ticket')->assertDontSee($this->ticket->reference);

    $this->post('/my-ticket/code', ['digits' => str_split(ticketCode())])->assertRedirect('/my-ticket');
    $this->get('/my-ticket')->assertOk()->assertSee($this->ticket->reference)->assertDontSee($other->reference);

    $this->travel(31)->minutes();
    $this->get('/my-ticket')->assertDontSee($this->ticket->reference);
});

test('done ends access on a shared device', function () {
    findTicket('0771234567');
    $this->post('/my-ticket/code', ['code' => ticketCode()]);
    $this->post('/my-ticket/leave');

    $this->get('/my-ticket')->assertDontSee($this->ticket->reference);
});

test('known and unknown numbers look the same', function () {
    $unfinished = Guest::factory()->create(['phone_e164' => '+94775555555']);
    $pages = [];

    foreach (['0771234567', '0779999999', '0775555555'] as $phone) {
        $this->flushSession();
        findTicket($phone)->assertRedirect('/my-ticket/code')->assertSessionHasNoErrors();
        $page = preg_replace(['/name="(_token|csrf-token)" (value|content)="[^"]+"/', '/\+94 77 \d{3} \d{4}/', '/otpForm\(\d+/', '/in \d+s/'], '', $this->get('/my-ticket/code')->getContent());

        // More wrong codes than a real one allows.
        foreach (range(1, 7) as $_) {
            $this->post('/my-ticket/code', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $pages[] = [$page, session('errors')->first('code'), $this->post('/my-ticket/code/resend')->getSession()->get('status')];
    }

    expect($pages[1])->toBe($pages[0])->and($pages[2])->toBe($pages[0])
        ->and(OtpCode::count())->toBe(1)
        ->and(Guest::count())->toBe(2);
});

test('the code can be emailed, but only to the address on the booking', function () {
    Mail::fake();
    findTicket('0771234567');
    $this->post('/my-ticket/code/resend', ['email' => '1', 'address' => 'stranger@example.com'])->assertRedirect('/my-ticket/code');

    Mail::assertSent(OtpMail::class, fn (OtpMail $mail) => $mail->hasTo('nimal@example.com'));
    Mail::assertSentCount(1);
});

test('asking for codes is limited for every number', function (string $phone) {
    config(['messaging.otp.max_per_destination_hour' => 2]);

    findTicket($phone);
    findTicket($phone);
    $this->flushSession();
    findTicket($phone)->assertSessionHasErrors('phone');
})->with(['0771234567', '0779999999']);

test('a code for booking does not open tickets', function () {
    $this->post('/reserve', ['country' => 'LK', 'phone' => '0771234567']);
    $code = ticketCode();
    findTicket('0771234567');
    OtpCode::latest('id')->first()->delete();

    $this->post('/my-ticket/code', ['code' => $code])->assertSessionHasErrors('code');
});

test('cancelled tickets are marked and have no QR code', function () {
    $this->ticket->update(['status' => 'cancelled']);
    findTicket('0771234567');
    $this->post('/my-ticket/code', ['code' => ticketCode()]);

    $this->get('/my-ticket')->assertSee('This ticket was cancelled')->assertDontSee('Download PDF');
});
