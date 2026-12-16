<?php

use App\Enums\Party;
use App\Http\Controllers\Booking\DetailsController;
use App\Http\Controllers\Booking\PaymentController;
use App\Http\Controllers\Booking\PhoneController;
use App\Http\Controllers\Booking\TicketController;
use App\Http\Controllers\Booking\VerifyController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyTicketController;
use App\Http\Controllers\Payments\MockCheckoutController;
use App\Http\Controllers\TicketDownloadController;
use App\Services\Availability;
use Illuminate\Support\Facades\Route;

// Each party has its own copy of every guest page: Christmas at /, New Year at /new-year.
// Link to them with $event->route('reserve'), which picks the right copy.
foreach (Party::cases() as $party) {
    Route::prefix($party->path())->name($party->routePrefix())->group(function () {
        Route::get('/', HomeController::class)->name('home');
        Route::view('/terms', 'terms')->name('terms');

        // Polled by the landing page to keep the "tickets left" figures current.
        Route::get('/availability', fn (Availability $availability) => response()->json($availability->snapshot()))
            ->middleware('throttle:120,1,availability')
            ->name('availability');

        // The booking wizard. Which booking is being made is kept in the session.
        Route::prefix('reserve')->middleware('throttle:120,1,reserve')->group(function () {
            Route::get('/', [PhoneController::class, 'create'])->name('reserve');
            Route::post('/', [PhoneController::class, 'store'])->name('reserve.phone');
            Route::post('/restart', [PhoneController::class, 'restart'])->name('reserve.restart');

            Route::get('/verify', [VerifyController::class, 'create'])->name('reserve.verify');
            Route::post('/verify', [VerifyController::class, 'store'])->name('reserve.verify.store');
            Route::post('/verify/resend', [VerifyController::class, 'resend'])->name('reserve.verify.resend');
            Route::post('/verify/email', [VerifyController::class, 'email'])->name('reserve.verify.email');
            Route::get('/verify/status', [VerifyController::class, 'status'])->name('reserve.verify.status');

            Route::get('/details', [DetailsController::class, 'create'])->name('reserve.details');
            Route::post('/details', [DetailsController::class, 'store'])->name('reserve.details.store');

            Route::get('/payment', [PaymentController::class, 'show'])->name('reserve.payment');
            Route::post('/payment', [PaymentController::class, 'store'])->name('reserve.payment.start');
            Route::get('/payment/return', [PaymentController::class, 'return'])->name('reserve.return');
            Route::get('/resume/{reservation}', [PaymentController::class, 'resume'])->name('reserve.resume');
            Route::get('/ticket', TicketController::class)->name('reserve.ticket');
        });

        Route::prefix('my-ticket')->middleware('throttle:60,1,my-ticket')->controller(MyTicketController::class)->group(function () {
            Route::get('/', 'show')->name('my-ticket');
            Route::post('/', 'send')->name('my-ticket.send');
            Route::get('/code', 'code')->name('my-ticket.code');
            Route::post('/code', 'verify')->name('my-ticket.verify');
            Route::post('/code/resend', 'resend')->name('my-ticket.resend');
            Route::post('/leave', 'leave')->name('my-ticket.leave');
        });
    });
}

// The pretend payment provider. Both requests use the same signed URL.
Route::middleware(['signed:relative', 'throttle:60,1,mock-gateway'])->group(function () {
    Route::get('/mock-gateway/{payment:gateway_ref}', [MockCheckoutController::class, 'show'])->name('mock-gateway.show');
    Route::post('/mock-gateway/{payment:gateway_ref}', [MockCheckoutController::class, 'pay']);
});

// This path is part of the WhatsApp template approved by Meta: don't change it.
Route::get('/tickets/{ticket}', TicketDownloadController::class)->middleware('throttle:60,1,tickets')->name('tickets.download');

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
require __DIR__.'/gate.php';
