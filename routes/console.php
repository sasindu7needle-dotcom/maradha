<?php

use App\Models\OtpCode;
use App\Services\BookingService;
use App\Services\Health;
use App\Services\Reminders;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('holds:release', function (BookingService $bookings) {
    $this->info($bookings->releaseExpiredHolds().' expired holds released.');
})->purpose('Give back seats whose hold has run out');

Artisan::command('otp:prune', function () {
    $count = OtpCode::where('created_at', '<', now()->subDays(config('messaging.otp.keep_days')))->delete();
    $this->info("{$count} old codes deleted.");
})->purpose('Delete old one-time codes');

Artisan::command('reminders:send', function (Reminders $reminders) {
    $this->info($reminders->sendDue().' guests reminded.');
})->purpose('Remind guests one day and three hours before the party');

Schedule::call(fn (Health $health) => $health->beat())->name('heartbeat')->everyMinute();
Schedule::command('reminders:send')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('holds:release')->everyMinute()->withoutOverlapping();
Schedule::command('otp:prune')->daily();
