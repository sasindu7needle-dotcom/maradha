<?php

use App\Enums\MessageStatus;
use App\Enums\StaffRole;
use App\Enums\TicketStatus;
use App\Models\Checkin;
use App\Models\EmailLog;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Guest;
use App\Models\LineupArtist;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use App\Models\WhatsappMessage;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** One of everything, so each page has rows to draw. */
function busyEvent(): Reservation
{
    $paid = Reservation::factory()->paid()->create(['special_requests' => 'A high chair', 'additional_guests' => ['Kasun Silva']]);
    Checkin::factory()->for($paid->ticket)->create();
    Checkin::factory()->for($paid->ticket)->create(['method' => 'override', 'override_reason' => 'Lost phone', 'approved_by' => staff()->id]);
    Reservation::factory()->draft()->for(Guest::factory()->unverified())->create();
    Reservation::factory()->pendingPayment()->create();
    Reservation::factory()->refunded()->create();
    Payment::factory()->failed()->for(Reservation::factory())->create();
    WhatsappMessage::factory()->for($paid->guest)->create(['purpose' => 'ticket', 'status' => 'failed', 'error_code' => '131026', 'error_message' => 'Undeliverable']);
    EmailLog::record($paid->guest, 'TicketMail', $paid->ticket, MessageStatus::Sent);
    OtpCode::factory()->for($paid->guest)->create();
    GalleryImage::factory()->create();
    LineupArtist::factory()->create();
    Faq::factory()->create();

    return $paid->refresh();
}

test('every admin page opens, with and without data', function (bool $busy) {
    $this->actingAs(staff(StaffRole::SuperAdmin));
    $urls = ['/', '/stats', '/reservations', '/reservations/create', '/checkins', '/checkins?show=overrides', '/checkins?live=1', '/payments', '/payments?status=owed',
        '/guests', '/ticket-types', '/ticket-types/create', '/content/gallery', '/content/lineup', '/content/faqs', '/settings',
        '/logs', '/logs?tab=whatsapp&status=failed', '/logs?tab=email', '/logs?tab=codes', '/staff', '/staff/create'];

    if ($busy) {
        busyEvent();
        array_push($urls, ...Reservation::all()->map(fn ($r) => "/reservations/{$r->public_id}"), ...Payment::all()->map(fn ($p) => "/payments/{$p->id}"),
            ...Guest::all()->map(fn ($g) => "/guests/{$g->id}"), ...TicketType::all()->map(fn ($t) => "/ticket-types/{$t->id}/edit"),
            ...User::all()->map(fn ($u) => "/staff/{$u->id}/edit"));
    }

    foreach ($urls as $url) {
        expect($this->get("/admin{$url}")->status())->toBe(200, $url);
    }
})->with(['empty' => false, 'busy' => true]);

test('only super admins manage staff, and gatekeepers see no admin pages', function () {
    $this->actingAs(staff());
    $this->get('/admin/staff')->assertForbidden();
    $this->post('/admin/staff', [])->assertForbidden();
    $this->get('/admin/reservations')->assertOk()->assertDontSee(route('admin.staff.index'));

    $this->actingAs(staff(StaffRole::Gatekeeper));
    foreach (['', '/stats', '/reservations', '/settings', '/logs', '/export/guests.csv'] as $path) {
        $this->get("/admin{$path}")->assertForbidden();
    }
});

test('bookings can be searched and filtered', function (Closure $query, bool $found) {
    $reservation = Reservation::factory()->paid()->for(Guest::factory()->state(['name' => 'Nimali Perera', 'email' => 'nimali@example.com', 'phone_e164' => '+94771234567']))->create();
    Reservation::factory()->for(Guest::factory()->state(['name' => 'Someone Else']))->create();

    $page = $this->actingAs(staff())->get('/admin/reservations?'.http_build_query($query($reservation)));

    $found ? $page->assertSee('Nimali Perera') : $page->assertDontSee('Nimali Perera');
    $page->assertDontSee('Someone Else');
})->with([
    'reference' => [fn ($r) => ['q' => $r->ticket->reference], true],
    'reference without dashes' => [fn ($r) => ['q' => strtolower(str_replace('-', '', $r->ticket->reference))], true],
    'name' => [fn ($r) => ['q' => 'nimali'], true],
    'email' => [fn ($r) => ['q' => 'nimali@example'], true],
    'local phone' => [fn ($r) => ['q' => '077 123 4567'], true],
    'paid' => [fn ($r) => ['status' => 'paid'], true],
    'ticket type' => [fn ($r) => ['type' => $r->ticket_type_id], true],
    'not inside' => [fn ($r) => ['inside' => 'no'], true],
    'inside' => [fn ($r) => ['inside' => 'yes'], false],
    'wildcard is plain text' => [fn ($r) => ['q' => '%'], false],
    'another day' => [fn ($r) => ['date' => '2020-01-01'], false],
]);

test('the timeline tells the whole story and highlights overrides', function () {
    $paid = busyEvent();

    $this->actingAs(staff())->get(route('admin.reservations.show', $paid))->assertOk()
        ->assertSeeInOrder(['Timeline'])
        ->assertSee('Payment received')->assertSee('Ticket emailed')->assertSee('let in without a code')->assertSee('Lost phone')->assertSee('A high chair');
});

test('logs never show codes or whole phone numbers', function () {
    $paid = busyEvent();
    $this->actingAs(staff());

    $codes = $this->get('/admin/logs?tab=codes')->assertOk()->getContent();
    expect($codes)->not->toContain(OtpCode::first()->code_hash);
    $this->get('/admin/logs?tab=whatsapp')->assertSee('Undeliverable')->assertDontSee($paid->guest->phone_e164)->assertSee($paid->guest->maskedPhone());
});

test('exports hold the right rows and cannot run formulas', function () {
    Reservation::factory()->paid()->for(Guest::factory()->state(['name' => '=HYPERLINK("http://bad")', 'phone_e164' => '+94771234567']))->create();
    Reservation::factory()->for(Guest::factory()->state(['name' => 'Not Paid']))->create();
    $this->actingAs(staff());

    $csv = file_get_contents($this->get('/admin/export/reservations.csv?status=paid')->assertOk()->baseResponse->getFile()->getPathname());
    expect($csv)->toContain("'=HYPERLINK")->toContain('"+94771234567"')->not->toContain('Not Paid');

    foreach (['guests', 'checkins', 'payments'] as $table) {
        $this->get("/admin/export/{$table}.xlsx")->assertOk()->assertDownload();
    }

    $sheet = IOFactory::load($this->get('/admin/export/guests.xlsx')->baseResponse->getFile()->getPathname())->getActiveSheet();
    expect($sheet->getCell('B2')->getValue())->toBe('+94771234567')->and($sheet->getCell('A2')->getDataType())->toBe('s');
});

test('the printed guest list holds valid tickets only', function () {
    $paid = Reservation::factory()->paid()->create();
    $refunded = Reservation::factory()->refunded()->create();

    $html = view('admin.guest-list-pdf', ['tickets' => Ticket::with('reservation.guest', 'reservation.ticketType')->where('status', TicketStatus::Valid)->get()])->render();
    expect($html)->toContain($paid->ticket->reference)->not->toContain($refunded->ticket->reference)->not->toContain($paid->guest->phone_e164);

    expect($this->actingAs(staff())->get('/admin/export/guest-list.pdf')->assertOk()->getContent())->toStartWith('%PDF');
});

test('money that arrived for a dead booking is flagged as owed', function () {
    $reservation = Reservation::factory()->expired()->create();
    Payment::factory()->for($reservation)->create(['status' => 'paid', 'paid_at' => now(), 'gateway_ref' => 'LATE-1']);
    Reservation::factory()->paid()->create();

    $this->actingAs(staff())->get('/admin/payments?status=owed')->assertSee('1 payment to check')->assertSee('LATE-1')->assertDontSee('MOCK-');
});
