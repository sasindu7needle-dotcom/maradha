<?php

use App\Models\Checkin;
use App\Models\Guest;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

test('a ticket gets a readable reference and a random token', function () {
    $ticket = Reservation::factory()->paid()->create()->ticket;

    expect($ticket->reference)->toMatch('/^MRX26-[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$/')
        ->and(str($ticket->token)->isUuid(4))->toBeTrue()
        ->and($ticket->admits)->toBe(2);
});

test('a booking cannot be given two tickets', function () {
    $reservation = Reservation::factory()->paid()->create();

    Ticket::factory()->for($reservation)->create();
})->throws(UniqueConstraintViolationException::class);

test('the same gateway payment cannot be recorded twice', function () {
    $payment = Payment::factory()->create();

    Payment::factory()->create(['gateway_ref' => $payment->gateway_ref]);
})->throws(UniqueConstraintViolationException::class);

test('the database refuses to let in more people than a ticket admits', function () {
    $ticket = Reservation::factory()->paid()->create(['quantity' => 2])->ticket;
    Checkin::factory()->for($ticket)->create(['people_count' => 2]);

    expect($ticket->refresh()->remainingEntries())->toBe(0);

    $ticket->increment('checked_in_count');
})->throws(QueryException::class);

test('codes and ID numbers are never stored in plain text', function () {
    $guest = Guest::factory()->create(['nic' => '199012345678']);
    $otp = OtpCode::factory()->for($guest)->create(['code_hash' => '123456']);

    expect(Hash::check('123456', $otp->code_hash))->toBeTrue()
        ->and(DB::table('guests')->value('nic'))->not->toContain('199012345678')
        ->and($guest->refresh()->nic)->toBe('199012345678')
        ->and($guest->toArray())->not->toHaveKey('nic')
        ->and(Activity::all()->toJson())->not->toContain('199012345678');
});

test('phone numbers can be masked for the gate', function () {
    expect(Guest::factory()->make(['phone_e164' => '+94771234567'])->maskedPhone())->toBe('+94 77 *** **67')
        ->and(Guest::factory()->make(['phone_e164' => null])->maskedPhone())->toBeNull();
});

test('money is shown in rupees', function () {
    expect(Money::format(750_000))->toBe('LKR 7,500')
        ->and(Money::format(123_405))->toBe('LKR 1,234.05')
        ->and(Money::format(0))->toBe('LKR 0');
});
