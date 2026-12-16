<?php

use App\Mail\ReminderMail;
use App\Models\Checkin;
use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    config(['messaging.otp_channel' => 'email', 'event.date' => '2026-12-24', 'event.start_time' => '18:00']);
    $this->travelTo('2026-12-20 12:00');
    $this->paid = fn (bool $wants = true) => Reservation::factory()->paid()->for(Guest::factory()->state(['whatsapp_opt_in' => $wants]))->create();
});

function remindAt(string $time): void
{
    test()->travelTo($time);
    test()->artisan('reminders:send')->assertSuccessful();
}

test('guests who asked are reminded once a day before and once three hours before', function () {
    ($this->paid)();
    ($this->paid)(false);
    Reservation::factory()->refunded()->for(Guest::factory()->state(['whatsapp_opt_in' => true]))->create();

    foreach (['2026-12-23 17:55' => 0, '2026-12-23 18:05' => 1, '2026-12-23 18:10' => 1, '2026-12-24 12:00' => 1, '2026-12-24 15:05' => 2, '2026-12-24 15:10' => 2, '2026-12-24 19:00' => 2] as $time => $sent) {
        remindAt($time);
        Mail::assertSentCount($sent);
    }
    Mail::assertSent(ReminderMail::class, fn ($mail) => str_contains($mail->render(), 'tomorrow at 6:00 PM'));
});

test('nobody who is already inside is reminded', function () {
    Checkin::factory()->for(($this->paid)()->ticket)->create();

    remindAt('2026-12-24 15:30');
    Mail::assertNothingSent();
});

test('reminders can be switched off', function () {
    ($this->paid)();
    Setting::create(['key' => 'reminders_enabled', 'value' => '0']);

    remindAt('2026-12-23 18:05');
    Mail::assertNothingSent();
});
