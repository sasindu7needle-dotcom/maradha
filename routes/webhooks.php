<?php

use App\Http\Controllers\Payments\CallbackController;
use App\Http\Controllers\Webhooks\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

// Loaded without the "web" group: no sessions, cookies or CSRF. Requests prove
// who they are with a signature instead.
Route::middleware('throttle:600,1,webhooks')->group(function () {
    Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
    Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive']);

    // The gateway's signature is checked by its handleCallback(). {order} is our own
    // order number, for gateways that add their own query string to the address.
    Route::match(['get', 'post'], '/payments/{gateway}/callback/{order?}', CallbackController::class)->name('payments.callback');
});
