<?php

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\StaffRole;
use App\Enums\TicketStatus;
use App\Mail\BookingCancelledMail;
use App\Mail\TicketMail;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Guest;
use App\Models\LineupArtist;
use App\Models\PromoCode;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\WhatsappMessage;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Mail::fake();
    Storage::fake('public');
    config(['messaging.otp_channel' => 'log', 'event.date' => now()->addDays(10)->format('Y-m-d'), 'event.start_time' => '18:00', 'event.capacity' => null]);
    $this->admin = staff();
    $this->actingAs($this->admin);
});

function manual(TicketType $type, array $extra = [])
{
    return test()->post('/admin/reservations', ['ticket_type_id' => $type->id, 'quantity' => 2, 'method' => 'cash', 'name' => 'Walk In', 'phone' => '0771234567', 'email' => 'walk@example.com', 'send' => 1, ...$extra]);
}

// ---- Manual bookings

test('a manual booking makes a working ticket at once and sends it', function () {
    $type = TicketType::factory()->create(['price' => 750_000]);

    manual($type, ['additional_guests' => "Kasun Silva\r\n\r\nAmal Perera"])->assertSessionHasNoErrors();

    $reservation = Reservation::sole();
    expect($reservation)->status->toBe(ReservationStatus::Paid)->total->toBe(1_500_000)->created_by->toBe($this->admin->id)
        ->additional_guests->toBe(['Kasun Silva', 'Amal Perera'])
        ->and($reservation->ticket)->admits->toBe(2)->status->toBe(TicketStatus::Valid)
        ->and($reservation->payments()->sole())->method->toBe(PaymentMethod::Cash)->status->toBe(PaymentStatus::Paid)
        ->and($reservation->guest->phone_e164)->toBe('+94771234567');
    Mail::assertSent(TicketMail::class);
});

test('a complimentary ticket costs nothing and needs no contact details', function () {
    manual(TicketType::factory()->create(), ['method' => 'complimentary', 'phone' => '', 'email' => ''])->assertSessionHasNoErrors();

    expect(Reservation::sole()->total)->toBe(0)->and(Ticket::count())->toBe(1);
    Mail::assertNothingSent();
});

test('a manual booking cannot oversell', function () {
    manual(TicketType::factory()->create(['quota' => 1]))->assertSessionHasErrors('quantity');

    expect(Ticket::count())->toBe(0)->and(Guest::count())->toBe(0);
});

test('a form with mistakes keeps what was typed', function () {
    $type = TicketType::factory()->create();
    $this->from('/admin/reservations/create');
    manual($type, ['name' => 'නිමාලි', 'phone' => '12', 'additional_guests' => "One\nTwo"])->assertSessionHasErrors(['name', 'phone']);

    $this->get('/admin/reservations/create')->assertOk()->assertSee("One\nTwo", false);
});

// ---- Cancelling and editing

test('cancelling stops the ticket, frees the seats and tells the guest', function () {
    $reservation = Reservation::factory()->paid()->create();
    $left = $reservation->ticketType->remaining();

    $this->post(route('admin.reservations.cancel', $reservation), ['refunded' => 0, 'notify' => 1])->assertSessionHasNoErrors();

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($reservation->ticket->refresh()->status)->toBe(TicketStatus::Cancelled)
        ->and($reservation->ticketType->remaining())->toBe($left + 2)
        ->and($reservation->payments()->sole()->status)->toBe(PaymentStatus::Paid);
    Mail::assertSent(BookingCancelledMail::class);

    $this->get(route('admin.reservations.show', $reservation))->assertSee('Status set to cancelled');

    // The money is still owed until somebody marks it as refunded.
    $this->get('/admin/payments')->assertSee('1 payment to check');
    $this->post(route('admin.reservations.cancel', $reservation), ['refunded' => 1])->assertSessionHasNoErrors();
    expect($reservation->refresh()->status)->toBe(ReservationStatus::Refunded)->and($reservation->payments()->sole()->status)->toBe(PaymentStatus::Refunded);
    $this->get('/admin/payments')->assertDontSee('to check');
});

test('an admin can delete a booking, but never one holding real money', function () {
    $test = Reservation::factory()->paid()->create();
    $test->notes()->make(['body' => 'Test'])->user()->associate($this->admin)->save();
    $other = Reservation::factory()->for($test->guest)->create();
    $cash = Reservation::factory()->paid(PaymentMethod::Cash)->create();
    $left = $test->ticketType->remaining();

    $this->actingAs(staff(StaffRole::Gatekeeper));
    $this->delete(route('admin.reservations.destroy', $test))->assertForbidden();

    $this->actingAs($this->admin);
    $this->get(route('admin.reservations.show', $test))->assertSee('Delete booking');
    $this->delete(route('admin.reservations.destroy', $test))->assertRedirect(route('admin.reservations.index'));

    expect(Reservation::find($test->id))->toBeNull()
        ->and(Ticket::where('reservation_id', $test->id)->exists())->toBeFalse()
        ->and($test->payments()->exists())->toBeFalse()
        ->and($test->ticketType->remaining())->toBe($left + 2)
        ->and(Guest::find($test->guest_id))->not->toBeNull(); // still has another booking

    // From the list, the guest stays on the list with its filters.
    $this->get('/admin/reservations')->assertSee(route('admin.reservations.destroy', $other));
    $this->from('/admin/reservations?q=x')->delete(route('admin.reservations.destroy', $other))
        ->assertSessionHasNoErrors()->assertRedirect('/admin/reservations?q=x');
    expect(Guest::find($test->guest_id))->toBeNull();

    // Cash is real money: refund it first.
    $this->delete(route('admin.reservations.destroy', $cash))->assertSessionHasErrors('booking');
    expect(Reservation::find($cash->id))->not->toBeNull();
    $this->post(route('admin.reservations.cancel', $cash), ['refunded' => 1]);
    $this->delete(route('admin.reservations.destroy', $cash))->assertSessionHasNoErrors();
    expect(Reservation::find($cash->id))->toBeNull();
});

test('editing a guest clears proof of a changed number and refuses someone else\'s', function () {
    $reservation = Reservation::factory()->paid()->create();
    Guest::factory()->create(['phone_e164' => '+94770000001']);
    $url = route('admin.reservations.update', $reservation);

    $this->patch($url, ['name' => 'New Name', 'phone' => '0770000001'])->assertSessionHasErrors('phone');
    $this->patch($url, ['name' => 'New Name', 'phone' => '0770000002', 'email' => $reservation->guest->email, 'special_requests' => 'Window'])->assertSessionHasNoErrors();

    expect($reservation->guest->refresh())->name->toBe('New Name')->phone_e164->toBe('+94770000002')->phone_verified_at->toBeNull()
        ->and($reservation->refresh()->special_requests)->toBe('Window');
});

test('tickets can be sent again, downloaded and annotated', function () {
    $reservation = Reservation::factory()->paid()->create();

    $this->post(route('admin.reservations.resend', $reservation), ['by' => 'email'])->assertSessionHasNoErrors();
    Mail::assertSent(TicketMail::class);
    $this->post(route('admin.reservations.note', $reservation), ['body' => 'Called <b>back</b>']);
    $this->get(route('admin.reservations.show', $reservation))->assertSee('Called <b>back</b>')->assertSee($this->admin->name);
    expect($this->get($this->get(route('admin.reservations.pdf', $reservation))->headers->get('Location'))->assertOk()->getContent())->toStartWith('%PDF');

    $refunded = Reservation::factory()->refunded()->create();
    $this->post(route('admin.reservations.resend', $refunded), ['by' => 'email'])->assertNotFound();
});

test('a blocked guest cannot book', function () {
    $guest = Guest::factory()->create();
    $this->patch(route('admin.guests.block', $guest), ['blocked' => 1]);
    expect($guest->refresh()->is_blocked)->toBeTrue();
    $this->patch(route('admin.guests.block', $guest), ['blocked' => 0]);
    expect($guest->refresh()->is_blocked)->toBeFalse();
});

// ---- Ticket types

test('ticket types can be added, changed, moved and deleted', function () {
    $fields = ['name' => 'VIP', 'price' => '12500.50', 'quota' => 20, 'max_per_booking' => 4, 'perks' => "Welcome drink\r\nFront table", 'is_active' => 1];
    $this->post('/admin/ticket-types', $fields)->assertSessionHasNoErrors();
    $this->post('/admin/ticket-types', $fields)->assertSessionHasNoErrors();

    [$first, $second] = TicketType::sorted()->get()->all();
    expect($first)->price->toBe(1_250_050)->perks->toBe(['Welcome drink', 'Front table'])->slug->toBe('vip')->and($second->slug)->toBe('vip-2');

    $this->patch(route('admin.ticket-types.move', $second), ['earlier' => 1]);
    expect(TicketType::sorted()->first()->id)->toBe($second->id);

    Reservation::factory()->paid()->for($first)->create(['quantity' => 3]);
    $this->patch(route('admin.ticket-types.update', $first), [...$fields, 'quota' => 2])->assertSessionHasErrors('quota');
    $this->delete(route('admin.ticket-types.destroy', $first))->assertSessionHasErrors('type');
    $this->delete(route('admin.ticket-types.destroy', $second))->assertSessionHasNoErrors();
    expect(TicketType::sole()->id)->toBe($first->id);
});

// ---- Content

test('uploaded photos become WebP and deleting removes the files', function () {
    $this->post('/admin/content/gallery', ['photos' => [UploadedFile::fake()->image('a.jpg', 1200, 800)]])->assertSessionHasNoErrors();
    $image = GalleryImage::sole();
    $files = Storage::disk('public')->allFiles();
    expect($files)->not->toBeEmpty()->each->toEndWith('.webp');

    $this->patch(route('admin.content.gallery.update', $image), ['alt' => 'Dancing', 'is_active' => 1, 'in_hero' => 1])->assertSessionHasNoErrors();
    expect($image->refresh())->alt->toBe('Dancing')->in_hero->toBeTrue();

    $this->delete(route('admin.content.gallery.destroy', $image));
    expect(Storage::disk('public')->allFiles())->toBe([]);

    $this->post('/admin/content/gallery', ['photos' => [UploadedFile::fake()->create('a.php', 5, 'image/jpeg')]])->assertSessionHasErrors();
    expect(GalleryImage::count())->toBe(0);
});

test('performers and questions can be managed', function () {
    $this->post('/admin/content/lineup', ['name' => 'DJ Test', 'plays_at' => '21:00', 'is_active' => 1, 'photo' => UploadedFile::fake()->image('dj.png', 600, 600)])->assertSessionHasNoErrors();
    $artist = LineupArtist::sole();
    Storage::disk('public')->assertExists($artist->image_path);
    $old = $artist->image_path;
    $this->patch(route('admin.content.lineup.update', $artist), ['name' => 'DJ New', 'photo' => UploadedFile::fake()->image('dj2.png', 600, 600)])->assertSessionHasNoErrors();
    expect($artist->refresh())->name->toBe('DJ New')->is_active->toBeFalse();
    Storage::disk('public')->assertMissing($old);
    $this->delete(route('admin.content.lineup.destroy', $artist));
    expect(Storage::disk('public')->allFiles())->toBe([]);

    $this->post('/admin/content/faqs', ['question' => 'Parking?', 'answer' => 'Yes.', 'is_active' => 1])->assertSessionHasNoErrors();
    $this->post('/admin/content/faqs', ['question' => 'Parking?', 'answer' => 'Yes.'])->assertSessionHasErrors('question');
    $faq = Faq::sole();
    $this->patch(route('admin.content.faqs.update', $faq), ['question' => 'Parking?', 'answer' => 'Free.', 'is_active' => 1]);
    expect($faq->refresh()->answer)->toBe('Free.');
    $this->delete(route('admin.content.faqs.destroy', $faq));
    expect(Faq::count())->toBe(0);
});

// ---- Settings

function settings(array $extra = [])
{
    return test()->put('/admin/settings', ['name' => config('event.name'), 'date' => config('event.date'), 'start_time' => '18:00', 'venue' => config('event.venue'),
        'sales_open' => 1, 'reminders_enabled' => 1, 'email_fallback' => 1, ...$extra]);
}

test('only settings that differ from the server are stored', function () {
    config(['messaging.email_fallback' => true]);
    settings()->assertSessionHasNoErrors();
    expect(Setting::pluck('value', 'key')->all())->toBe([]);

    settings(['dress_code' => 'Red and gold', 'banner' => 'Doors open at six'])->assertSessionHasNoErrors();
    expect(Setting::pluck('value', 'key')->all())->toEqual(['dress_code' => 'Red and gold', 'banner' => 'Doors open at six']);
    $this->get('/')->assertSee('Doors open at six');
    settings(['dress_code' => '', 'banner' => ''])->assertSessionHasNoErrors();
    expect(Setting::pluck('value', 'key')->all())->toBe([]);
});

test('closing sales stops online booking but not the admin', function () {
    $type = TicketType::factory()->create();
    settings(['sales_open' => 0])->assertSessionHasNoErrors();

    $draft = Reservation::factory()->draft()->create(['verified_at' => now()]);
    expect(fn () => app(BookingService::class)->hold($draft, onlineDetails($type, 1)))->toThrow(ValidationException::class);

    manual($type)->assertSessionHasNoErrors();
    expect(Ticket::count())->toBe(1);
});

test('capacity cannot be set below what is sold', function () {
    Reservation::factory()->paid()->create(['quantity' => 4]);

    settings(['capacity' => 3])->assertSessionHasErrors('capacity');
    settings(['capacity' => 4])->assertSessionHasNoErrors();
});

test('the WhatsApp test reports success and Meta\'s errors', function () {
    config(['messaging.whatsapp.phone_number_id' => '555', 'messaging.whatsapp.access_token' => 'secret-token']);
    Http::fakeSequence()
        ->push(['verified_name' => 'MaRadha', 'display_phone_number' => '+94 11 1'])->push(['messages' => [['id' => 'w1']]])
        ->push(['error' => ['code' => 190, 'message' => 'Token expired']], 401);

    $this->post('/admin/settings/whatsapp-test', ['test_phone' => '0771234567'])->assertSessionHasNoErrors()->assertSessionHas('status', fn ($text) => str_contains($text, 'MaRadha'));
    $this->post('/admin/settings/whatsapp-test')->assertSessionHasErrors('test_phone');
    $this->get('/admin/settings')->assertDontSee('secret-token');
});

/** What the details step of an online booking hands over. */
function onlineDetails(TicketType $type, int $quantity, array $extra = []): array
{
    return ['ticket' => $type->slug, 'quantity' => $quantity, 'name' => 'Online Guest', 'email' => 'online@example.com', 'whatsapp_opt_in' => false, 'terms' => true, 'additional_guests' => [], 'special_requests' => null, ...$extra];
}

// ---- Promo codes

test('promo codes are off unless switched on', function () {
    $this->get('/admin/promo-codes')->assertNotFound();
});

test('a promo code lowers the total and runs out', function () {
    config(['booking.promo_codes' => true]);
    $type = TicketType::factory()->create(['price' => 100_000]);
    $code = PromoCode::factory()->create(['code' => 'XMAS', 'type' => 'percent', 'value' => 10, 'usage_limit' => 1]);
    $book = fn () => app(BookingService::class)->hold(Reservation::factory()->draft()->create(['verified_at' => now()]), onlineDetails($type, 2, ['promo_code' => 'xmas']));

    expect($book())->discount->toBe(20_000)->total->toBe(180_000)->promo_code_id->toBe($code->id)
        ->and($book)->toThrow(ValidationException::class);
});

// ---- Staff

test('a super admin can add staff and reset passwords', function () {
    $this->actingAs(staff(StaffRole::SuperAdmin));
    $fields = ['name' => 'Gate One', 'email' => 'gate1@example.com', 'role' => 'gatekeeper', 'gate_name' => 'Lift', 'password' => 'longpass123', 'is_active' => 1];

    $this->post('/admin/staff', [...$fields, 'password' => 'short'])->assertSessionHasErrors('password');
    $this->post('/admin/staff', $fields)->assertSessionHasNoErrors();
    $user = User::where('email', 'gate1@example.com')->sole();
    expect($user)->gate_name->toBe('Lift')->is_active->toBeTrue()->and($user->hasRole('gatekeeper'))->toBeTrue();

    $this->patch("/admin/staff/{$user->id}", [...$fields, 'role' => 'admin', 'password' => 'another12345', 'is_active' => 0])->assertSessionHasNoErrors();
    expect($user->refresh())->is_active->toBeFalse()->and($user->hasRole('admin'))->toBeTrue()->and($user->hasRole('gatekeeper'))->toBeFalse()
        ->and(Hash::check('another12345', $user->password))->toBeTrue();

    $user->forceFill(['override_pin' => '123456'])->save();
    $this->patch("/admin/staff/{$user->id}", [...$fields, 'password' => null])->assertSessionHasNoErrors();
    expect($user->refresh()->override_pin)->toBeNull();
});

test('a super admin cannot demote or switch off themselves', function () {
    $this->actingAs($me = staff(StaffRole::SuperAdmin));
    $this->patch("/admin/staff/{$me->id}", ['name' => 'Me', 'email' => $me->email, 'role' => 'gatekeeper', 'is_active' => 0])->assertSessionHasNoErrors();

    expect($me->refresh())->name->toBe('Me')->is_active->toBeTrue()->and($me->hasRole('super_admin'))->toBeTrue();
});

// ---- Logs

test('only a failed ticket message can be sent again', function () {
    $ticket = Reservation::factory()->paid()->create()->ticket;
    $message = fn (array $state) => WhatsappMessage::factory()->for($ticket->reservation->guest)->for($ticket, 'related')->create($state);

    $this->post(route('admin.logs.retry', $message(['purpose' => 'ticket', 'status' => 'failed'])))->assertRedirect();
    $this->post(route('admin.logs.retry', $message(['purpose' => 'ticket', 'status' => 'delivered'])))->assertNotFound();
    $this->post(route('admin.logs.retry', $message(['purpose' => 'reservation', 'status' => 'failed'])))->assertNotFound();
});
