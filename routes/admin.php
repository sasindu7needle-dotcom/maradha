<?php

use App\Enums\Party;
use App\Enums\StaffRole;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\LineupController;
use App\Http\Controllers\Admin\LogController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TicketTypeController;
use Illuminate\Support\Facades\Route;

// Admin panel: super_admin and admin. Each party has its own copy, Christmas at /admin and
// New Year at /admin/new-year, so two open tabs can't save to each other's party.
// Guests, logs and staff are shared. Link with $event->route('admin.dashboard').
foreach (Party::cases() as $party) {
    Route::prefix('admin/'.$party->path())
        ->name($party->routePrefix().'admin.')
        ->middleware(['auth', 'active', 'role:'.StaffRole::adminPanel(), 'same-party'])
        ->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/stats', [DashboardController::class, 'stats'])->name('stats');

            Route::resource('reservations', ReservationController::class)->except('edit', 'destroy');
            Route::controller(ReservationController::class)->prefix('reservations/{reservation}')->name('reservations.')->group(function () {
                Route::post('/resend', 'resend')->middleware('throttle:20,1,admin-send')->name('resend');
                Route::post('/cancel', 'cancel')->name('cancel');
                Route::post('/notes', 'note')->name('note');
                Route::get('/pdf', 'pdf')->name('pdf');
            });
            Route::delete('/reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');

            Route::get('/checkins', CheckinController::class)->name('checkins.index');
            Route::resource('payments', PaymentController::class)->only('index', 'show');
            Route::resource('guests', GuestController::class)->only('index', 'show');
            Route::patch('/guests/{guest}/block', [GuestController::class, 'block'])->name('guests.block');

            Route::put('/ticket-types/seats', [TicketTypeController::class, 'seats'])->name('ticket-types.seats');
            Route::resource('ticket-types', TicketTypeController::class)->except('show');
            Route::patch('/ticket-types/{ticket_type}/move', [TicketTypeController::class, 'move'])->name('ticket-types.move');

            Route::prefix('content')->name('content.')->group(function () {
                foreach (['gallery' => [GalleryController::class, 'image'], 'lineup' => [LineupController::class, 'artist'], 'faqs' => [FaqController::class, 'faq']] as $path => [$controller, $item]) {
                    // The sidebar's "Content" item opens the gallery.
                    Route::get($path, [$controller, 'index'])->name($path === 'gallery' ? 'index' : $path);
                    Route::post($path, [$controller, 'store'])->name("{$path}.store");
                    Route::patch("{$path}/{{$item}}", [$controller, 'update'])->name("{$path}.update");
                    Route::patch("{$path}/{{$item}}/move", [$controller, 'move'])->name("{$path}.move");
                    Route::delete("{$path}/{{$item}}", [$controller, 'destroy'])->name("{$path}.destroy");
                }
            });

            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::post('/settings/whatsapp-test', [SettingsController::class, 'test'])->middleware('throttle:5,1,whatsapp-test')->name('settings.test');

            Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
            Route::post('/logs/whatsapp/{message}/retry', [LogController::class, 'retry'])->middleware('throttle:20,1,admin-send')->name('logs.retry');

            Route::get('/export/guest-list.pdf', [ExportController::class, 'guestList'])->middleware('throttle:10,1,export')->name('export.guest-list');
            Route::get('/export/{table}.{format}', [ExportController::class, 'table'])->middleware('throttle:10,1,export')
                ->whereIn('table', ['reservations', 'guests', 'checkins', 'payments'])->whereIn('format', ['csv', 'xlsx'])->name('export');

            if (config('booking.promo_codes')) {
                Route::resource('promo-codes', PromoCodeController::class)->only('index', 'store', 'update');
            }

            Route::resource('staff', StaffController::class)->except('show', 'destroy')
                ->parameters(['staff' => 'user'])->middleware('role:'.StaffRole::SuperAdmin->value);
        });
}
