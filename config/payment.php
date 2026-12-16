<?php

use App\Payments\MockGateway;
use App\Payments\PayHereGateway;

return [
    /*
     | "mock" is a pretend checkout for testing. It refuses to run in production,
     | where it would hand out free tickets. To add a real provider, finish
     | App\Payments\PayHereGateway (or write another class like it) and set
     | PAYMENT_DRIVER to its name.
     */
    'driver' => env('PAYMENT_DRIVER', 'mock'),

    // TEMPORARY, for testing a live server before a real provider works: lets "mock"
    // run in production, where every ticket is free. Turn it off before selling.
    'mock_in_production' => (bool) env('PAYMENT_MOCK_IN_PRODUCTION', false),

    // Skips the pretend card form: "Pay" goes straight to the ticket. Mock only.
    'mock_instant' => (bool) env('PAYMENT_MOCK_INSTANT', false),

    'gateways' => [
        'mock' => MockGateway::class,
        'payhere' => PayHereGateway::class,
    ],

    'payhere' => [
        'merchant_id' => env('PAYHERE_MERCHANT_ID'),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET'),
        'sandbox' => (bool) env('PAYHERE_SANDBOX', true),
    ],
];
