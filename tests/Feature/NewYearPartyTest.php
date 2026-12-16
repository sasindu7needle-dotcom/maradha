<?php

use App\Enums\EntryBlock;
use App\Enums\Party;
use App\Enums\PaymentStatus;
use App\Enums\StaffRole;
use App\Mail\PaymentFailedMail;
use App\Mail\ReminderMail;
use App\Mail\TicketMail;
use App\Models\Checkin;
use App\Models\GalleryImage;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\TicketType;
use App\Payments\PaymentResult;
use App\Services\BookingService;
use App\Services\CheckinService;
use App\Services\EventDetails;
use App\Services\Health;
use App\Services\PaymentService;
use App\Support\TicketReference;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-12-15 12:00:00');
    Mail::fake();
    config([
        'messaging.otp_channel' => 'log',
        'messaging.otp.max_per_ip_hour' => 100,
        'event.name' => 'Christmas Party',
        'event.date' => '2026-12-24',
        'event.start_time' => '18:00',
        'event.end_time' => null,
        'event.capacity' => null,
        'event.contact_phone' => '+94 11 255 0136',
        'event.gate_any_day' => false,
        'event.new_year.name' => 'New Year Party',
        'event.new_year.date' => '2026-12-31',
        'event.new_year.start_time' => '20:00',
        'event.new_year.capacity' => null,
        'payment.mock_instant' => true,
    ]);
    // The same name and slug for both, as a hotel would really set them up.
    $this->christmas = TicketType::factory()->create(['name' => 'Standard', 'slug' => 'standard', 'price' => 500_000, 'quota' => 10]);
    $this->newYear = TicketType::factory()->create(['event' => Party::NewYear, 'name' => 'Standard', 'slug' => 'standard', 'price' => 900_000, 'quota' => 20]);
});

function bookingFor(TicketType $type, string $name = 'Nimal Perera', array $attributes = []): Reservation
{
    return Reservation::factory()->for($type)->for(Guest::factory()->state(['name' => $name]))->paid()->create($attributes);
}

/** Takes one guest through the whole wizard at /new-year. */
function bookNewYear(): Reservation
{
    test()->post('/new-year/reserve', ['country' => 'LK', 'phone' => '0771234567', 'ticket' => 'standard'])->assertRedirect('/new-year/reserve/verify');
    $code = Cache::get('dev-otp:'.OtpCode::latest('id')->value('id'));
    test()->post('/new-year/reserve/verify', ['code' => $code])->assertRedirect('/new-year/reserve/details');
    test()->get('/new-year/reserve/details')->assertOk()->assertSee('900000')->assertDontSee('500000');
    test()->post('/new-year/reserve/details', ['name' => 'Nimal Perera', 'email' => 'nimal@example.com', 'ticket' => 'standard', 'quantity' => 2, 'terms' => 1])
        ->assertRedirect('/new-year/reserve/payment');
    test()->get('/new-year/reserve/payment')->assertOk()->assertSee('LKR 18,000');
    $callback = test()->post('/new-year/reserve/payment')->assertRedirect()->headers->get('Location');
    test()->get($callback)->assertRedirect('/new-year/reserve/payment/return');
    test()->get('/new-year/reserve/payment/return')->assertRedirect('/new-year/reserve/ticket');

    return Reservation::latest('id')->first();
}

test('each party has its own landing page', function () {
    $this->get('/')->assertOk()->assertSee(['24', 'LKR 5,000'])->assertDontSee('LKR 9,000')->assertDontSee('New Year');
    $this->get('/new-year')->assertOk()
        ->assertSee(['31', 'LKR 9,000', '+94 11 255 0136'])
        ->assertSee(route('new-year.reserve', ['ticket' => 'standard']))
        ->assertDontSee(['LKR 5,000', 'Christmas'])
        // The Christmas tree is not shown on the New Year page: it has its own artwork.
        ->assertDontSee('images/hero/hero-desktop')
        ->assertSee('images/hero/new-year/hero-desktop-1672.webp');
});

test('no link on a New Year page leads to a Christmas one', function () {
    foreach (['', '/terms', '/reserve', '/my-ticket'] as $path) {
        preg_match_all('~(?:href|action)="'.preg_quote(url('/'), '~').'(/?[^"]*)"~', $this->get("/new-year{$path}")->assertOk()->getContent(), $links);
        $pages = collect($links[1])->reject(fn (string $link) => preg_match('~\.(svg|png|css)$~', $link));
        expect($pages)->not->toBeEmpty()->each->toStartWith('/new-year');
    }
});

test('a guest can book the New Year party from start to finish', function () {
    $reservation = bookNewYear();

    expect($reservation)->event->toBe(Party::NewYear)->total->toBe(1_800_000)->ticket_type_id->toBe($this->newYear->id)
        ->and($reservation->ticket->reference)->toStartWith('MRN27-')
        ->and($this->christmas->remaining())->toBe(10);
    $this->get('/new-year/reserve/ticket')->assertOk()->assertSee(['New Year Party', 'Thursday 31 December 2026'])->assertDontSee('Christmas');

    Mail::assertSent(TicketMail::class, function (TicketMail $mail) {
        expect($mail->envelope()->subject)->toContain('New Year Party')
            ->and($mail->render())->toContain('31 December 2026')->not->toContain('Christmas');

        return true;
    });
    expect(app(EventDetails::class)->for(Party::Christmas)->name())->toBe('Christmas Party');
});

test('both parties can be booked in one browser without mixing them up', function () {
    $this->post('/reserve', ['country' => 'LK', 'phone' => '0771234567', 'ticket' => 'standard'])->assertRedirect('/reserve/verify');
    $christmas = Reservation::sole();
    $this->travel(2)->minutes();

    $newYear = bookNewYear();

    expect($christmas->refresh())->event->toBe(Party::Christmas)
        ->and($newYear->guest_id)->toBe($christmas->guest_id);
    $this->get('/reserve/ticket')->assertRedirect('/reserve/verify');
});

test('holding seats for one party keeps the hold on the other', function () {
    $guest = Guest::factory()->create();
    $held = Reservation::factory()->for($this->christmas)->for($guest)->create();
    $draft = Reservation::factory()->draft()->for($guest)->create(['event' => Party::NewYear, 'verified_at' => now()]);

    app(BookingService::class)->hold($draft, [
        'name' => 'Nimal', 'email' => 'n@example.com', 'ticket' => 'standard', 'quantity' => 1, 'additional_guests' => [], 'whatsapp_opt_in' => false,
    ]);

    expect($held->refresh()->hasLiveHold())->toBeTrue()
        ->and($draft->refresh()->ticket_type_id)->toBe($this->newYear->id);
});

test('capacity and closing sales count for one party only', function () {
    config(['event.capacity' => 4, 'event.new_year.capacity' => 6]);
    bookingFor($this->christmas, attributes: ['quantity' => 4]);

    $this->getJson('/availability')->assertJson(['left' => 0]);
    $this->getJson('/new-year/availability')->assertJson(['left' => 6, 'types' => ['standard' => ['state' => 'available']]]);
    // A payment callback has no address to take the party from: the ticket type decides.
    app(EventDetails::class)->use(Party::Christmas);
    expect(app(BookingService::class)->seatsLeft($this->newYear, new Reservation))->toBe(6);

    Setting::create(['event' => Party::NewYear, 'key' => 'sales_open', 'value' => '0']);
    $this->getJson('/new-year/availability')->assertJson(['types' => ['standard' => ['state' => 'closed']]]);
    $this->getJson('/availability')->assertJson(['types' => ['standard' => ['state' => 'sold_out']]]);
});

test('a discount code works for its own party only', function () {
    config(['booking.promo_codes' => true]);
    PromoCode::factory()->create(['code' => 'PARTY']);
    $reservation = Reservation::factory()->draft()->create(['event' => Party::NewYear, 'verified_at' => now()]);

    app(BookingService::class)->hold($reservation, [
        'name' => 'Nimal', 'email' => 'n@example.com', 'ticket' => 'standard', 'quantity' => 1, 'additional_guests' => [], 'whatsapp_opt_in' => false, 'promo_code' => 'PARTY',
    ]);
})->throws(ValidationException::class);

test('a declined payment leads back to the New Year booking', function () {
    $reservation = Reservation::factory()->for($this->newYear)->create();
    app(PaymentService::class)->start($reservation);
    app(PaymentService::class)->settle('mock', new PaymentResult(Payment::sole()->gateway_ref, PaymentStatus::Failed, []));

    Mail::assertSent(PaymentFailedMail::class, function (PaymentFailedMail $mail) use ($reservation) {
        preg_match('~/new-year/reserve/resume/[^"]+~', $mail->render(), $link);
        $link = html_entity_decode($link[0]);
        $this->get($link)->assertRedirect('/new-year/reserve/payment')->assertSessionHas('booking-new_year', $reservation->public_id);

        return true;
    });
});

test('find my ticket shows each ticket with its own party', function () {
    $guest = Guest::factory()->create();
    foreach ([$this->christmas, $this->newYear] as $type) {
        Reservation::factory()->for($type)->for($guest)->paid()->create();
    }

    $this->withSession(['my-ticket.verified' => ['guest' => $guest->id, 'until' => now()->addMinutes(5)->timestamp]])
        ->get('/my-ticket')->assertOk()->assertSee(['Christmas Party', 'Thursday 24 December 2026', 'New Year Party', 'Thursday 31 December 2026']);
});

test('reminders go out by each party\'s own date', function () {
    config(['messaging.otp_channel' => 'email']);
    foreach ([$this->christmas, $this->newYear] as $type) {
        Reservation::factory()->for($type)->for(Guest::factory()->state(['whatsapp_opt_in' => true]))->paid()->create();
    }

    $this->travelTo('2026-12-23 19:00');
    $this->artisan('reminders:send');
    Mail::assertSentCount(1);
    Mail::assertSent(ReminderMail::class, fn ($mail) => $mail->envelope()->subject === 'Christmas Party starts tomorrow at 6:00 PM');

    $this->travelTo('2026-12-30 21:00');
    $this->artisan('reminders:send');
    Mail::assertSentCount(2);
    Mail::assertSent(ReminderMail::class, fn ($mail) => str_contains($mail->render(), 'New Year Party starts tomorrow at 8:00 PM'));
});

test('WhatsApp tickets use the template that names the party', function () {
    config(['messaging.otp_channel' => 'whatsapp', 'messaging.whatsapp.phone_number_id' => '555', 'messaging.whatsapp.access_token' => 'token']);
    Http::fake(['*/media' => Http::response(['id' => 'm1']), '*/messages' => Http::response(['messages' => [['id' => 'w1']]])]);
    $reservation = bookingFor($this->newYear);

    $this->actingAs(staff())->post("/admin/new-year/reservations/{$reservation->public_id}/resend", ['by' => 'whatsapp'])->assertSessionHasNoErrors();

    Http::assertSent(fn ($request) => ($request['template']['name'] ?? '') === 'new_year_ticket_confirmation'
        && $request['template']['components'][1]['parameters'][1]['text'] === 'Thursday 31 December 2026, 8:00 PM');
});

// ---- Admin panel

test('the admin panel keeps the two guest lists apart', function () {
    $christmas = bookingFor($this->christmas, 'Carol Silva');
    $newYear = bookingFor($this->newYear, 'Nadia Fernando');
    foreach ([$christmas, $newYear] as $reservation) {
        Checkin::factory()->for($reservation->ticket)->create();
    }
    $this->actingAs(staff());

    foreach (['reservations', 'guests', 'payments', 'checkins'] as $page) {
        $this->get("/admin/{$page}")->assertOk()->assertSee('Carol Silva')->assertDontSee('Nadia Fernando');
        $this->get("/admin/new-year/{$page}")->assertOk()->assertSee('Nadia Fernando')->assertDontSee('Carol Silva');
        $file = file_get_contents($this->get("/admin/new-year/export/{$page}.csv")->assertOk()->baseResponse->getFile()->getPathname());
        expect($file)->toContain('Nadia Fernando')->not->toContain('Carol Silva');
    }

    expect($this->getJson('/admin/stats')->json('cards.Revenue.value'))->toBe('LKR 10,000')
        ->and($this->getJson('/admin/new-year/stats')->json('cards.Revenue.value'))->toBe('LKR 18,000')
        ->and($this->getJson('/admin/new-year/stats')->json('cards.Paid tickets.value'))->toBe('2');
});

test('the dashboard counts tickets, not bookings, beside the revenue', function () {
    $earlyBird = TicketType::factory()->create(['event' => Party::NewYear, 'price' => 500_000, 'quota' => 20]);
    bookingFor($this->newYear, 'Two Standard', ['quantity' => 2, 'unit_price' => 900_000, 'total' => 1_800_000]);
    bookingFor($earlyBird, 'One Early Bird', ['quantity' => 1, 'unit_price' => 500_000, 'total' => 500_000]);
    $this->actingAs(staff());

    $cards = $this->getJson('/admin/new-year/stats')->json('cards');

    expect($cards['Revenue']['value'])->toBe('LKR 23,000')
        ->and($cards['Paid tickets']['value'])->toBe('3')
        ->and($cards['Paid tickets']['note'])->toStartWith('In 2 bookings');
});

test('a guest of both parties is one guest, counted separately', function () {
    $guest = Guest::factory()->create(['name' => 'Both Parties']);
    Reservation::factory()->count(2)->for($this->christmas)->for($guest)->paid()->create();
    $newYear = Reservation::factory()->for($this->newYear)->for($guest)->paid()->create(['quantity' => 3]);
    Reservation::factory()->for($this->newYear)->for($guest)->cancelled()->create(['quantity' => 5]);
    $this->actingAs(staff());

    $count = fn (string $url) => $this->get($url)->viewData('guests')->sole()->only('reservations_count', 'tickets_count');
    expect($count('/admin/guests'))->toBe(['reservations_count' => 2, 'tickets_count' => 2])
        ->and($count('/admin/new-year/guests'))->toBe(['reservations_count' => 2, 'tickets_count' => 1])
        ->and((int) $this->get('/admin/new-year/guests')->viewData('guests')->sole()->people)->toBe(3);

    $this->get("/admin/guests/{$guest->id}")->assertSee(route('new-year.admin.reservations.show', $newYear));
});

test('one party\'s admin pages cannot open or change the other\'s records', function () {
    $christmas = bookingFor($this->christmas);
    $this->actingAs(staff());

    $this->get("/admin/new-year/reservations/{$christmas->public_id}")->assertNotFound();
    $this->post("/admin/new-year/reservations/{$christmas->public_id}/cancel")->assertNotFound();
    $this->get("/admin/new-year/payments/{$christmas->payments()->value('id')}")->assertNotFound();
    $this->get("/admin/new-year/ticket-types/{$this->christmas->id}/edit")->assertNotFound();
    $this->post('/admin/new-year/reservations', ['name' => 'Walk In', 'ticket_type_id' => $this->christmas->id, 'quantity' => 1, 'method' => 'cash'])
        ->assertSessionHasErrors('ticket_type_id');
    $this->get("/admin/reservations/{$christmas->public_id}")->assertOk();
});

test('staff add tickets and bookings to the party they are looking at', function () {
    $this->actingAs(staff());

    $this->post('/admin/new-year/ticket-types', ['name' => 'Balcony', 'price' => 100, 'quota' => 5, 'max_per_booking' => 5, 'is_active' => 1])
        ->assertRedirect('/admin/new-year/ticket-types');
    $type = TicketType::firstWhere('slug', 'balcony');
    expect($type->event)->toBe(Party::NewYear);

    $this->post('/admin/new-year/reservations', ['name' => 'Walk In', 'ticket_type_id' => $type->id, 'quantity' => 2, 'method' => 'cash'])->assertSessionHasNoErrors();
    expect(Reservation::sole())->event->toBe(Party::NewYear)
        ->and(Reservation::sole()->ticket->reference)->toStartWith('MRN27-');

    // Ordering moves within a party's own list.
    $this->patch("/admin/new-year/ticket-types/{$type->id}/move", ['earlier' => 1]);
    expect(TicketType::forParty(Party::NewYear)->sorted()->pluck('slug')->all())->toBe(['balcony', 'standard']);
});

test('settings are saved for one party, except the messaging ones', function () {
    $this->actingAs(staff());
    $form = [
        'name' => 'New Year\'s Eve', 'date' => '2026-12-31', 'start_time' => '21:00', 'venue' => app(EventDetails::class)->get('venue') ?? 'Sky Yard',
        'contact_phone' => '+94 11 255 0136', 'sales_open' => 1, 'reminders_enabled' => 1, 'otp_channel' => 'email',
    ];
    $this->put('/admin/new-year/settings', $form)->assertSessionHasNoErrors();

    $event = app(EventDetails::class);
    expect($event->for(Party::NewYear)->name())->toBe('New Year\'s Eve')
        ->and($event->for(Party::Christmas)->name())->toBe('Christmas Party')
        ->and($event->for(Party::Christmas)->startsAt()->format('H:i'))->toBe('18:00')
        ->and($event->for(Party::Christmas)->get('otp_channel'))->toBe('email')
        // Unchanged contact details aren't copied, so they keep following Christmas's.
        ->and(Setting::where('key', 'contact_phone')->exists())->toBeFalse();

    Setting::create(['key' => 'contact_phone', 'value' => '+94 11 000 0000']);
    expect($event->for(Party::NewYear)->get('contact_phone'))->toBe('+94 11 000 0000');
});

test('seats are set for one party at a time, never below what is sold', function () {
    bookingFor($this->newYear, attributes: ['quantity' => 4]);
    $this->actingAs(staff());
    $save = fn (?int $total, int $quota) => $this->put('/admin/new-year/ticket-types/seats', [
        // The Christmas ticket is ignored, even if a form names it.
        'capacity' => $total, 'quota' => [$this->newYear->id => $quota, $this->christmas->id => 999],
    ]);

    $save(50, 30)->assertSessionHasNoErrors();
    $event = app(EventDetails::class);
    expect($this->newYear->refresh()->quota)->toBe(30)
        ->and($this->christmas->refresh()->quota)->toBe(10)
        ->and($event->for(Party::NewYear)->capacity())->toBe(50)
        ->and($event->for(Party::Christmas)->capacity())->toBeNull();
    $this->getJson('/new-year/availability')->assertJson(['left' => 26]);

    $save(50, 3)->assertSessionHasErrors("quota.{$this->newYear->id}");
    $save(3, 40)->assertSessionHasErrors('capacity');
    expect($this->newYear->refresh()->quota)->toBe(30);

    $save(null, 30)->assertSessionHasNoErrors();
    expect($event->for(Party::NewYear)->capacity())->toBeNull();
});

test('every New Year admin page opens and stays in New Year', function () {
    $reservation = bookingFor($this->newYear);
    $this->actingAs(staff(StaffRole::SuperAdmin));

    foreach (['', '/reservations', '/reservations/create', "/reservations/{$reservation->public_id}", '/checkins', '/payments', "/payments/{$reservation->payments()->value('id')}",
        '/guests', "/guests/{$reservation->guest_id}", '/ticket-types', '/ticket-types/create', "/ticket-types/{$this->newYear->id}/edit",
        '/content/gallery', '/content/lineup', '/content/faqs', '/settings', '/logs', '/staff'] as $path) {
        $html = $this->get("/admin/new-year{$path}")->assertOk()->assertSee('New Year Party')->getContent();
        // Everything except the switch to Christmas, which is one link at the top of the sidebar.
        $html = preg_replace('~<nav aria-label="Event".*?</nav>~s', '', $html);
        preg_match_all('~"'.preg_quote(url('/admin'), '~').'(/[^"]*)?"~', $html, $links);
        expect($links[1])->not->toBeEmpty()->each->toStartWith('/new-year');
    }
});

test('the same photo can be in both galleries, with its own files', function () {
    $image = GalleryImage::factory()->create(['source_hash' => str_repeat('a', 64)]);

    expect(GalleryImage::factory()->create(['event' => Party::NewYear, 'source_hash' => $image->source_hash])->exists)->toBeTrue()
        ->and(GalleryImage::forParty(Party::Christmas)->sole()->id)->toBe($image->id);
});

// ---- The gate

test('a ticket only opens the gate on its own party\'s night', function (string $time, ?EntryBlock $christmas, ?EntryBlock $newYear) {
    $tickets = [bookingFor($this->christmas)->ticket, bookingFor($this->newYear)->ticket];
    $this->travelTo($time);

    expect(array_map(fn ($ticket) => app(CheckinService::class)->block($ticket), $tickets))->toBe([$christmas, $newYear]);
})->with([
    'Christmas Eve' => ['2026-12-24 19:00', null, EntryBlock::TooEarly],
    'in between' => ['2026-12-28 19:00', EntryBlock::Over, EntryBlock::TooEarly],
    'New Year\'s Eve' => ['2026-12-31 21:00', EntryBlock::Over, null],
]);

test('a New Year ticket without a date is still refused on Christmas Eve', function () {
    config(['event.new_year.date' => null]);
    $ticket = bookingFor($this->newYear)->ticket;

    $this->travelTo('2026-12-24 19:00');
    expect(app(CheckinService::class)->block($ticket))->toBe(EntryBlock::TooEarly);
});

test('the gate works for the party that is on, and finds both kinds of ticket', function () {
    $christmas = bookingFor($this->christmas, 'Carol Silva')->ticket;
    $newYear = bookingFor($this->newYear, 'Nadia Fernando')->ticket;
    $this->actingAs(staff(StaffRole::Gatekeeper));

    $this->travelTo('2026-12-24 19:00');
    $this->get('/gate')->assertSee(['Christmas Party', 'MRX26-'])->assertDontSee('New Year Party');
    // Read out without its prefix, which the form fills in with tonight's.
    expect(TicketReference::find(substr($newYear->reference, 6), Party::Christmas)->is($newYear))->toBeTrue();
    $this->post('/gate/lookup', ['reference' => $newYear->reference])->assertRedirect("/gate/t/{$newYear->token}");
    $this->get("/gate/t/{$newYear->token}")->assertSee(['Wrong day', 'New Year Party', '31 December']);

    $this->travelTo('2026-12-31 21:00');
    $this->get('/gate')->assertSee(['New Year Party', 'MRN27-', 'of 2 guests']);
    $this->get("/gate/t/{$newYear->token}")->assertOk()->assertSee('Send code');
    $this->get("/gate/t/{$christmas->token}")->assertSee(['The event is over', 'Christmas Party']);
});

test('the launch check warns when New Year tickets are on sale without a date', function () {
    $must = fn () => implode(' ', app(Health::class)->beforeLaunch()['must']);
    expect($must())->not->toContain('New Year');

    config(['event.new_year.date' => null]);
    expect($must())->toContain('New Year');

    // Not set up yet: that must not stop the Christmas site from going live.
    $this->newYear->delete();
    expect($must())->not->toContain('New Year');
});
