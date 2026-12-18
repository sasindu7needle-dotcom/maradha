<?php

use App\Payments\MockGateway;
use App\Payments\PaycorpGateway;
use App\Payments\PayHereGateway;

return [
    /*
     | "mock" is a pretend checkout for testing. It refuses to run in production,
     | where it would hand out free tickets. "paycorp" is the real one: Sampath
     | Bank's card gateway, with the PAYCORP_* values below.
     */
    'driver' => env('PAYMENT_DRIVER', 'mock'),

    // Skips the pretend card form: "Pay" goes straight to the ticket. Mock only.
    'mock_instant' => (bool) env('PAYMENT_MOCK_INSTANT', false),

    'gateways' => [
        'mock' => MockGateway::class,
        'paycorp' => PaycorpGateway::class,
        'payhere' => PayHereGateway::class,
    ],

    // From the bank's "API credentials" sheet. Keep them in .env only, never in git.
    'paycorp' => [
        // The whole address, e.g. https://sampath.paycorp.lk/rest/service/proxy
        'endpoint' => env('PAYCORP_ENDPOINT'),
        'auth_token' => env('PAYCORP_AUTH_TOKEN'),
        'hmac_secret' => env('PAYCORP_HMAC_SECRET'),
        // The LKR one, if the sheet lists several.
        'client_id' => env('PAYCORP_CLIENT_ID'),
        'version' => env('PAYCORP_API_VERSION', '1.04'),
    ],

    'payhere' => [
        'merchant_id' => env('PAYHERE_MERCHANT_ID'),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET'),
        'sandbox' => (bool) env('PAYHERE_SANDBOX', true),
    ],
];
