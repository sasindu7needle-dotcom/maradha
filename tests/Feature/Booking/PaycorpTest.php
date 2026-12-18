<?php

use App\Enums\Party;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Mail\PaymentFailedMail;
use App\Mail\TicketMail;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Payments\PaymentResult;
use App\Services\BookingService;
use App\Services\Health;
use App\Services\PaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

const PAYCORP = 'https://paycorp.example/rest/service/proxy';

beforeEach(function () {
    config([
        'messaging.otp_channel' => 'log',
        'event.date' => now()->addDays(10)->format('Y-m-d'),
        'event.start_time' => '18:00',
        'event.capacity' => null,
        'payment.driver' => 'paycorp',
        'payment.paycorp' => ['endpoint' => PAYCORP, 'auth_token' => 'token-123', 'hmac_secret' => 'secret-456', 'client_id' => '14000123', 'version' => '1.04'],
    ]);
    Mail::fake();
    fakePaycorp();
    $this->type = TicketType::factory()->create(['name' => 'Standard', 'slug' => 'standard', 'price' => 750_000, 'quota' => 10, 'max_per_booking' => 6]);
    $this->reservation = Reservation::factory()->for($this->type)->create(['quantity' => 2, 'verified_at' => now()]);
});

/**
 * Pretends to be Paycorp. Http::fake() can't be replaced once set, so tests change
 * what it answers through test()->paycorp instead:
 *   complete: fn (Payment) => responseData, or a full response, for PAYMENT_COMPLETE
 *   init, refund: a full response for PAYMENT_INIT or PAYMENT_REAL_TIME
 *   down: throw a connection error
 */
function fakePaycorp(): void
{
    test()->paycorp = (object) ['complete' => null, 'init' => null, 'refund' => null, 'down' => false];

    Http::fake([PAYCORP => function (HttpRequest $request) {
        $state = test()->paycorp;
        $body = json_decode($request->body(), true);

        if ($state->down) {
            throw new ConnectionException('timed out');
        }

        return match ($body['operation']) {
            'PAYMENT_INIT' => $state->init ?? Http::response(['responseData' => ['reqid' => 'REQ-'.$body['requestData']['clientRef'], 'expireAt' => 'later', 'paymentPageUrl' => 'https://paycorp.example/pay/abc']]),
            'PAYMENT_COMPLETE' => (function () use ($state, $body) {
                $answer = ($state->complete ?? fn ($p) => approved($p))(Payment::where('gateway_ref', substr($body['requestData']['reqid'], 4))->first());

                return is_array($answer) ? Http::response(['responseData' => $answer]) : $answer;
            })(),
            'PAYMENT_REAL_TIME' => $state->refund ?? Http::response(['responseData' => ['txnReference' => 'R1', 'responseCode' => '00', 'responseText' => 'Approved']]),
        };
    }]);
}

function approved(Payment $payment, array $changes = []): array
{
    return [
        'clientId' => 14000123, 'clientRef' => $payment->gateway_ref, 'transactionType' => 'PURCHASE',
        'creditCard' => ['type' => 'VISA', 'holderName' => 'N Perera', 'number' => '411111xxxxxx1111', 'expiry' => '1228'],
        'transactionAmount' => ['totalAmount' => 0, 'paymentAmount' => $payment->amount, 'serviceFeeAmount' => 0, 'currency' => 'LKR'],
        'txnReference' => 'TXN-1', 'responseCode' => '00', 'responseText' => 'Approved', 'authCode' => 'A1', 'settlementDate' => '2026-12-20',
        ...$changes,
    ];
}

/** Presses Pay, and returns where Paycorp sends the guest back to after the card page. */
function payAtPaycorp(?Reservation $reservation = null, string $prefix = ''): string
{
    $reservation ??= test()->reservation;
    $key = $reservation->event === Party::NewYear ? 'booking-new_year' : 'booking';
    test()->withSession([$key => $reservation->public_id])->post("{$prefix}/reserve/payment")->assertRedirect('https://paycorp.example/pay/abc');

    $payment = $reservation->payments()->sole();

    return "/payments/paycorp/callback/{$payment->gateway_ref}?reqid=REQ-{$payment->gateway_ref}&clientRef={$payment->gateway_ref}";
}

test('a guest pays at Paycorp and gets a ticket, on screen and by email', function () {
    $this->get(payAtPaycorp())->assertRedirect('/reserve/payment/return');
    $this->get('/reserve/payment/return')->assertRedirect('/reserve/ticket');
    $this->get('/reserve/ticket')->assertOk()->assertSee(Ticket::sole()->reference);

    expect($this->reservation->fresh()->status)->toBe(ReservationStatus::Paid)
        ->and(Payment::sole())->status->toBe(PaymentStatus::Paid)->gateway->toBe('paycorp')
        ->and(Payment::sole()->payload)->toMatchArray(['txnReference' => 'TXN-1', 'responseCode' => '00', 'card_type' => 'VISA', 'card_last4' => '1111']);
    Mail::assertSent(TicketMail::class);
    // Never the card number or the holder's name.
    expect(json_encode(DB::table('payments')->get()))->not->toContain('411111')->not->toContain('N Perera');
});

test('requests are signed the way Paycorp expects', function () {
    $this->get(payAtPaycorp());

    Http::assertSent(function (HttpRequest $request) {
        $body = json_decode($request->body(), true);

        return $request->url() === PAYCORP && $request->method() === 'POST'
            && $request->header('AUTHTOKEN')[0] === 'token-123'
            && $request->header('HMAC')[0] === hash_hmac('sha256', $request->body(), 'secret-456')
            && $body['operation'] === 'PAYMENT_INIT' && $body['version'] === '1.04' && $body['validateOnly'] === false
            && $body['requestData']['clientId'] === 14000123
            && $body['requestData']['transactionType'] === 'PURCHASE'
            // Cents, like our own amounts.
            && $body['requestData']['transactionAmount'] === ['paymentAmount' => 1_500_000, 'currency' => 'LKR']
            && $body['requestData']['clientRef'] === Payment::sole()->gateway_ref
            && $body['requestData']['redirect']['returnUrl'] === url('/payments/paycorp/callback/'.Payment::sole()->gateway_ref)
            && $body['requestData']['redirect']['returnMethod'] === 'GET';
    });
    Http::assertSent(fn (HttpRequest $request) => json_decode($request->body(), true)['operation'] === 'PAYMENT_COMPLETE'
        && json_decode($request->body(), true)['requestData'] === ['clientId' => 14000123, 'reqid' => 'REQ-'.Payment::sole()->gateway_ref]);
});

test('a declined card keeps the seats and can be retried', function () {
    $this->paycorp->complete = fn ($payment) => approved($payment, ['responseCode' => '05', 'responseText' => 'Do not honour', 'txnReference' => null]);

    $this->get(payAtPaycorp());
    $this->followingRedirects()->get('/reserve/payment/return')->assertOk()->assertSee("Your payment didn't go through", false);

    expect(Payment::sole())->status->toBe(PaymentStatus::Failed)->payload->toMatchArray(['responseCode' => '05'])
        ->and($this->reservation->fresh()->hasLiveHold())->toBeTrue()
        ->and(Ticket::count())->toBe(0);
    Mail::assertSent(PaymentFailedMail::class);
});

test('a page cancelled at Paycorp counts as not paid', function () {
    $this->paycorp->complete = fn () => Http::response(['error' => ['code' => 'T1', 'text' => 'Transaction cancelled']]);

    $this->get(payAtPaycorp())->assertRedirect('/reserve/payment/return');

    expect(Payment::sole())->status->toBe(PaymentStatus::Failed)->payload->toMatchArray(['error' => 'T1']);
});

test('if Paycorp cannot be reached, nothing is decided', function () {
    $callback = payAtPaycorp();
    $this->paycorp->down = true;

    $this->get($callback)->assertRedirect('/reserve/payment/return');

    expect(Payment::sole()->status)->toBe(PaymentStatus::Pending)->and(Ticket::count())->toBe(0);
});

test('a guest who has not paid cannot open the ticket page', function (string $outcome) {
    $callback = payAtPaycorp();

    // Before coming back from the card page at all.
    $this->get('/reserve/ticket')->assertRedirect('/reserve/payment');

    match ($outcome) {
        'declined' => $this->paycorp->complete = fn ($payment) => approved($payment, ['responseCode' => '05', 'responseText' => 'Do not honour']),
        'cancelled' => $this->paycorp->complete = fn () => Http::response(['error' => ['code' => 'T1', 'text' => 'Transaction cancelled']]),
        'unreachable' => $this->paycorp->down = true,
        'left open' => null,
    };

    if ($outcome !== 'left open') {
        $this->get($callback);
    }

    $this->get('/reserve/payment/return')->assertRedirect('/reserve/payment');
    $this->get('/reserve/ticket')->assertRedirect('/reserve/payment');

    expect($this->reservation->fresh()->status)->not->toBe(ReservationStatus::Paid)->and(Ticket::count())->toBe(0);
})->with(['left open', 'declined', 'cancelled', 'unreachable']);

test('coming back twice asks Paycorp once and issues one ticket', function () {
    $callback = payAtPaycorp();

    $this->get($callback);
    $this->get($callback);

    expect(Ticket::count())->toBe(1);
    Http::assertSentCount(2); // PAYMENT_INIT and one PAYMENT_COMPLETE
});

test('the return address cannot be forged', function () {
    $callback = payAtPaycorp();
    $ref = Payment::sole()->gateway_ref;

    $this->get("/payments/paycorp/callback/{$ref}")->assertForbidden();
    $this->get("/payments/paycorp/callback?reqid=REQ-{$ref}")->assertForbidden();
    $this->get('/payments/paycorp/callback/PAYCORP-NOTOURS?reqid=X')->assertForbidden();
    $this->get('/payments/mock/callback?ref='.$ref.'&status=approved')->assertNotFound();

    // Someone else's paid reqid, sent to this booking's address.
    $this->paycorp->complete = fn ($payment) => approved($payment, ['clientRef' => 'PAYCORP-SOMEONEELSE']);
    $this->get($callback)->assertForbidden();

    expect(Payment::sole()->status)->toBe(PaymentStatus::Pending)->and(Ticket::count())->toBe(0);
});

test('a charge for the wrong amount is refunded, not ticketed', function () {
    $this->paycorp->complete = fn ($payment) => approved($payment, ['transactionAmount' => ['paymentAmount' => 100, 'currency' => 'LKR']]);

    $this->get(payAtPaycorp());

    expect(Payment::sole()->status)->toBe(PaymentStatus::Refunded)->and(Ticket::count())->toBe(0);
});

test('money that arrives after the seats are gone is refunded through Paycorp', function () {
    $callback = payAtPaycorp();
    $this->travel(16)->minutes();
    app(BookingService::class)->releaseExpiredHolds();
    Reservation::factory()->for($this->type)->paid()->create(['quantity' => 9]);

    $this->get($callback);

    expect($this->reservation->payments()->sole()->status)->toBe(PaymentStatus::Refunded);
    Http::assertSent(function (HttpRequest $request) {
        $body = json_decode($request->body(), true);

        return $body['operation'] === 'PAYMENT_REAL_TIME' && $body['requestData']['transactionType'] === 'REFUND'
            && $body['requestData']['originalTxnReference'] === 'TXN-1' && $body['requestData']['transactionAmount']['paymentAmount'] === 1_500_000;
    });
});

test('a refund Paycorp refuses is left for staff to return by hand', function () {
    app(PaymentService::class)->start($this->reservation);
    $payment = Payment::sole();
    $this->paycorp->refund = Http::response(['responseData' => ['responseCode' => '12', 'responseText' => 'Invalid']]);
    $this->reservation->forceFill(['status' => ReservationStatus::Cancelled])->save();

    app(PaymentService::class)->settle('paycorp', new PaymentResult($payment->gateway_ref, PaymentStatus::Paid, ['txnReference' => 'TXN-1']));

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)->and(Payment::owedBack()->count())->toBe(1);
});

test('a New Year guest comes back to the New Year booking', function () {
    config(['event.new_year.date' => now()->addDays(12)->format('Y-m-d'), 'event.new_year.start_time' => '20:00', 'event.new_year.capacity' => null]);
    $type = TicketType::factory()->create(['event' => Party::NewYear, 'name' => 'Standard', 'slug' => 'standard', 'price' => 900_000, 'quota' => 20]);
    $reservation = Reservation::factory()->for($type)->create(['event' => Party::NewYear, 'quantity' => 1, 'verified_at' => now()]);

    $this->get(payAtPaycorp($reservation, '/new-year'))->assertRedirect('/new-year/reserve/payment/return');
    $this->get('/new-year/reserve/payment/return')->assertRedirect('/new-year/reserve/ticket');

    expect($reservation->fresh()->ticket->reference)->toStartWith('MRN27');
});

test('Paycorp is not used until its credentials are filled in', function () {
    config(['payment.paycorp.hmac_secret' => '']);

    expect(implode(' ', app(Health::class)->beforeLaunch()['must']))->toContain('PAYCORP_HMAC_SECRET');
    expect(fn () => app(PaymentService::class)->start($this->reservation))->toThrow(RuntimeException::class, 'PAYCORP_HMAC_SECRET');
    Http::assertNothingSent();
});

test('if the card page cannot be opened, the guest is told and keeps the seats', function () {
    $this->paycorp->init = Http::response('Service unavailable', 503);

    $this->withSession(['booking' => $this->reservation->public_id])->post('/reserve/payment')->assertRedirect('/reserve/payment');
    $this->followingRedirects()->get('/reserve/payment')->assertOk()->assertSee("couldn't open the card payment page");

    expect($this->reservation->fresh()->hasLiveHold())->toBeTrue();
});

test('paying on a card page opened before the booking was changed is refunded', function () {
    $callback = payAtPaycorp();
    app(BookingService::class)->hold($this->reservation, [
        'name' => 'Nimal', 'email' => 'n@example.com', 'ticket' => 'standard', 'quantity' => 5,
        'additional_guests' => [], 'whatsapp_opt_in' => false,
    ]);

    $this->get($callback);

    expect($this->reservation->payments()->sole()->status)->toBe(PaymentStatus::Refunded)
        ->and($this->reservation->fresh()->status)->toBe(ReservationStatus::Held);
    Http::assertSent(fn (HttpRequest $request) => json_decode($request->body(), true)['operation'] === 'PAYMENT_REAL_TIME');
});
