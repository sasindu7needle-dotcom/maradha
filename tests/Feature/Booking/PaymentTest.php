<?php

use App\Enums\MessageStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Events\PaymentSucceeded;
use App\Mail\PaymentFailedMail;
use App\Mail\TicketMail;
use App\Models\EmailLog;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Payments\GatewayFactory;
use App\Payments\MockGateway;
use App\Payments\PaymentResult;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'log',
        'event.date' => now()->addDays(10)->format('Y-m-d'),
        'event.start_time' => '18:00',
        'event.capacity' => null,
    ]);
    Mail::fake();
    $this->type = TicketType::factory()->create(['name' => 'Standard', 'slug' => 'standard', 'price' => 750_000, 'quota' => 10, 'max_per_booking' => 6]);
    $this->reservation = Reservation::factory()->for($this->type)->create(['quantity' => 2, 'verified_at' => now()]);
});

/** Continues the booking in this test's browser. */
function inSession(?Reservation $reservation = null)
{
    return test()->withSession(['booking' => ($reservation ?? test()->reservation)->public_id]);
}

/** Opens the checkout and enters a card. Returns the address the gateway sends the guest to. */
function payWith(string $card, array $extra = [])
{
    $checkout = inSession()->post('/reserve/payment')->assertRedirect()->headers->get('Location');
    test()->get($checkout)->assertOk()->assertSee('Test mode')->assertSee('LKR 15,000');

    return test()->post($checkout, ['card' => $card, 'expiry' => '12/28', 'cvv' => '123', 'holder' => 'N Perera', ...$extra]);
}

function settle(Payment $payment, PaymentStatus $status = PaymentStatus::Paid): Payment
{
    return app(PaymentService::class)->settle('mock', new PaymentResult($payment->gateway_ref, $status, ['test' => true]));
}

function startPayment(?Reservation $reservation = null): Payment
{
    $reservation ??= test()->reservation;
    app(PaymentService::class)->start($reservation);

    return $reservation->payments()->latest('id')->first();
}

test('a paid booking gets a ticket, on screen and by email', function () {
    $callback = payWith('4242 4242 4242 4242')->assertRedirect()->headers->get('Location');

    $this->get($callback)->assertRedirect('/reserve/payment/return');
    $this->get('/reserve/payment/return')->assertRedirect('/reserve/ticket');

    $ticket = Ticket::sole();
    expect($this->reservation->fresh())->status->toBe(ReservationStatus::Paid)->hold_expires_at->toBeNull()
        ->and($ticket)->admits->toBe(2)->emailed_at->not->toBeNull()
        ->and($ticket->reference)->toMatch('/^MRX26-[A-Z0-9]{4}-[A-Z0-9]{4}$/')
        ->and(Payment::sole())->status->toBe(PaymentStatus::Paid)->amount->toBe(1_500_000)
        ->and(Payment::sole()->payload)->toEqual(['status' => 'approved', 'card_last4' => '4242', 'test' => true]);

    $this->get('/reserve/ticket')->assertOk()->assertSee($ticket->reference)->assertSee('Download PDF')->assertSee('calendar.google.com');

    Mail::assertSent(TicketMail::class, fn (TicketMail $mail) => $mail->hasTo($this->reservation->guest->email)
        && $mail->attachments()[0]->as === "MaRadha-Ticket-{$ticket->reference}.pdf");
    expect(EmailLog::sole())->status->toBe(MessageStatus::Sent)->mailable->toBe('TicketMail');
});

test('instant mode goes from Pay to the ticket without the card form', function () {
    config(['payment.mock_instant' => true]);

    inSession()->followingRedirects()->post('/reserve/payment')->assertOk()->assertSee(Ticket::sole()->reference);

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Paid)
        ->and(Payment::sole()->status)->toBe(PaymentStatus::Paid);
});

test('any card except the declined one succeeds', function (string $card, PaymentStatus $expected) {
    $this->get(payWith($card)->headers->get('Location'));

    expect(Payment::sole()->status)->toBe($expected);
})->with([
    ['5555555555554444', PaymentStatus::Paid],
    ['4000 0000 0000 0002', PaymentStatus::Failed],
]);

test('a declined card keeps the seats and can be retried', function () {
    $this->get(payWith('4000000000000002')->headers->get('Location'));

    $this->followingRedirects()->get('/reserve/payment/return')->assertOk()
        ->assertSee("Your payment didn't go through", false)->assertSee('Try again');
    expect($this->reservation->fresh()->hasLiveHold())->toBeTrue()->and(Ticket::count())->toBe(0);

    $this->withoutExceptionHandling()->get(payWith('4242424242424242')->headers->get('Location'));
    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Paid)->and(Payment::count())->toBe(2);
});

test('declined payments send one email, with a link back to the booking', function () {
    $this->get(payWith('4000000000000002')->headers->get('Location'));
    $this->get(payWith('4000000000000002')->headers->get('Location'));

    Mail::assertSentCount(1);
    Mail::assertSent(PaymentFailedMail::class, function (PaymentFailedMail $mail) {
        $url = $mail->content()->with['url'];

        // A different browser, with nothing in its session.
        $this->flushSession();
        $this->get($url)->assertRedirect('/reserve/payment');
        $this->get('/reserve/payment')->assertOk()->assertSee($this->reservation->guest->name);

        $this->flushSession();
        $this->get(str_replace('signature=', 'signature=0', $url))->assertRedirect('/reserve');
        $this->get('/reserve/payment')->assertRedirect('/reserve');

        return true;
    });
});

test('the retry link does not open a booking that is already paid', function () {
    $this->get(payWith('4000000000000002')->headers->get('Location'));
    $url = null;
    Mail::assertSent(PaymentFailedMail::class, function ($mail) use (&$url) {
        $url = $mail->content()->with['url'];

        return true;
    });
    settle(startPayment());

    $this->flushSession();
    $this->get($url)->assertRedirect('/reserve');
    $this->get('/reserve/ticket')->assertRedirect('/reserve');
});

test('repeated callbacks issue one ticket', function () {
    Event::fake([PaymentSucceeded::class]);
    $callback = payWith('4242424242424242')->headers->get('Location');

    $this->get($callback);
    $this->get($callback);
    $this->post($callback);

    expect(Ticket::count())->toBe(1);
    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

test('a late "failed" cannot undo a payment', function () {
    $payment = startPayment();
    settle($payment);
    settle($payment, PaymentStatus::Failed);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)->and($this->reservation->fresh()->status)->toBe(ReservationStatus::Paid);
});

test('callbacks and checkout links cannot be forged', function () {
    $callback = payWith('4000000000000002')->headers->get('Location');

    $this->get(str_replace('declined', 'approved', $callback))->assertForbidden();
    $this->get('/payments/mock/callback?ref='.Payment::sole()->gateway_ref.'&status=approved')->assertForbidden();
    $this->get('/payments/payhere/callback')->assertNotFound();
    $this->get('/mock-gateway/'.Payment::sole()->gateway_ref)->assertForbidden();

    expect(Ticket::count())->toBe(0);
});

test('a double click does not start two payments', function () {
    expect(startPayment()->id)->toBe(startPayment()->id)->and(Payment::count())->toBe(1);
});

test('payment needs a verified number and a live hold', function () {
    $this->post('/reserve/payment')->assertRedirect('/reserve/payment');

    $this->reservation->forceFill(['verified_at' => null])->save();
    inSession()->post('/reserve/payment');

    $this->reservation->forceFill(['verified_at' => now(), 'hold_expires_at' => now()->subMinute()])->save();
    inSession()->post('/reserve/payment')->assertRedirect('/reserve/payment');
    $this->get('/reserve/payment')->assertRedirect('/reserve/details');

    expect(Payment::count())->toBe(0);
});

test('a hold that runs out at the card form is not charged', function () {
    $checkout = inSession()->post('/reserve/payment')->headers->get('Location');
    $this->travel(16)->minutes();

    $this->post($checkout, ['card' => '4242424242424242', 'expiry' => '12/28', 'cvv' => '123', 'holder' => 'N'])
        ->assertRedirect('/reserve/payment/return');
    expect(Payment::sole()->status)->toBe(PaymentStatus::Pending);
});

test('money that arrives just after the hold still gets its seats', function () {
    $payment = startPayment();
    $this->travel(16)->minutes();
    app(BookingService::class)->releaseExpiredHolds();

    settle($payment);

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Paid);
});

test('money that arrives after the seats are gone is returned', function () {
    $payment = startPayment();
    $this->travel(16)->minutes();
    app(BookingService::class)->releaseExpiredHolds();
    Reservation::factory()->for($this->type)->paid()->create(['quantity' => 9]);

    settle($payment);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($this->reservation->fresh()->ticket)->toBeNull();
    inSession()->followingRedirects()->get('/reserve/payment/return')->assertOk()->assertSee('returned your money');
});

test('a checkout opened before the booking was changed cannot pay for the new one', function () {
    $payment = startPayment();
    app(BookingService::class)->hold($this->reservation, [
        'name' => 'Nimal', 'email' => 'n@example.com', 'ticket' => 'standard', 'quantity' => 5,
        'additional_guests' => [], 'whatsapp_opt_in' => false,
    ]);

    settle($payment);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($this->reservation->fresh())->status->toBe(ReservationStatus::Held)->quantity->toBe(5);

    // Changing the booking isn't a decline, so no error is shown for it.
    startPayment();
    app(BookingService::class)->hold($this->reservation, [
        'name' => 'Nimal', 'email' => 'n@example.com', 'ticket' => 'standard', 'quantity' => 4,
        'additional_guests' => [], 'whatsapp_opt_in' => false,
    ]);
    inSession()->get('/reserve/payment')->assertOk()->assertDontSee("didn't go through", false);
});

test('the card form checks its fields and never stores the card', function () {
    $response = payWith('123', ['expiry' => '13/28', 'cvv' => 'x', 'holder' => '']);

    $response->assertSessionHasErrors(['card', 'expiry', 'cvv', 'holder']);
    $this->get(payWith('4242424242424242')->headers->get('Location'));
    expect(json_encode(DB::table('payments')->get()))->not->toContain('4242424242424242')->not->toContain('N Perera');
});

test('the test gateway refuses to run in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(GatewayFactory::class)->make('mock'))->toThrow(LogicException::class);
    expect(fn () => new MockGateway)->toThrow(LogicException::class);
});

test('a cancelled booking does not trap the guest', function () {
    $this->reservation->forceFill(['status' => ReservationStatus::Cancelled])->save();

    inSession()->get('/reserve/details')->assertRedirect('/reserve');
    $this->get('/reserve')->assertOk();
});

test('names must be printable on the ticket', function (string $name, bool $ok) {
    $response = inSession()->post('/reserve/details', ['name' => $name, 'email' => 'a@example.com', 'ticket' => 'standard', 'quantity' => 1, 'terms' => '1']);

    $ok ? $response->assertRedirect('/reserve/payment') : $response->assertSessionHasErrors('name');
})->with([
    ["Anne-Marié O'Brien", true],
    ['Dr. K. de Silva (Jr)', true],
    ['නිමල් පෙරේරා', false],
    ['...', false],
]);
