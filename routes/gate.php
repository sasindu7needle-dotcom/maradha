<?php

use App\Enums\StaffRole;
use App\Http\Controllers\Gate\GateController;
use App\Http\Controllers\Gate\TicketController;
use Illuminate\Support\Facades\Route;

// Gate check-in: gatekeepers, plus admins. Limits are per person, not per address,
// because every phone at the gate is on the same Wi-Fi.
Route::prefix('gate')
    ->name('gate.')
    ->middleware(['auth', 'active', 'role:'.StaffRole::gate()])
    ->group(function () {
        Route::get('/', [GateController::class, 'index'])->name('index');
        Route::get('/activity', [GateController::class, 'activity'])->name('activity');
        Route::post('/lookup', [GateController::class, 'lookup'])->middleware('throttle:30,1,gate-lookup')->name('lookup');

        // Printed inside every QR code: don't change this path.
        Route::get('/t/{token}', [TicketController::class, 'show'])->middleware('throttle:60,1,gate-ticket')->name('ticket');

        Route::prefix('t/{ticket:token}')->group(function () {
            Route::post('/code', [TicketController::class, 'sendCode'])->middleware('throttle:20,1,gate-send')->name('code');
            Route::get('/code/status', [TicketController::class, 'codeStatus'])->name('code.status');
            Route::post('/admit', [TicketController::class, 'admit'])->middleware('throttle:30,1,gate-admit')->name('admit');
            Route::post('/override', [TicketController::class, 'override'])->middleware('throttle:30,1,gate-admit')->name('override');
        });

        Route::get('/admitted/{checkin}', [TicketController::class, 'result'])->name('admitted');
    });
