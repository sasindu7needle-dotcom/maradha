<?php

return [
    /*
     | Where one-time codes are sent: "whatsapp" in production, "log" for local
     | development (codes go to storage/logs/whatsapp.log and onto the page).
     | "log" refuses to run in production, where it would let anyone sign in.
     */
    'otp_channel' => env('OTP_CHANNEL', 'whatsapp'),

    // TEMPORARY, for testing a live server before WhatsApp works: lets OTP_CHANNEL=log
    // run in production and shows every code on the page, so anyone can book with
    // any number. Turn it off before the site is shared.
    'show_on_page' => (bool) env('OTP_SHOW_ON_PAGE', false),

    // Lets guests ask for the code by email when WhatsApp doesn't reach them.
    'email_fallback' => (bool) env('OTP_EMAIL_FALLBACK', false),

    'otp' => [
        'max_attempts' => 5,
        'lock_minutes' => 15,
        'max_per_destination_hour' => (int) env('OTP_MAX_PER_NUMBER_HOUR', 5),
        'max_per_ip_hour' => (int) env('OTP_MAX_PER_IP_HOUR', 5),
        'keep_days' => 30, // how long used codes stay in the OTP log

        // Lifetime and resend wait depend on where the code is used.
        'reservation' => ['ttl_minutes' => 10, 'resend_seconds' => 60],
        'my_ticket' => ['ttl_minutes' => 10, 'resend_seconds' => 60],
        'gate_checkin' => ['ttl_minutes' => 5, 'resend_seconds' => 30],
    ],

    'whatsapp' => [
        'version' => env('WHATSAPP_API_VERSION', 'v26.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
        'language' => env('WHATSAPP_TPL_LANG', 'en'),
        'templates' => [
            'otp' => env('WHATSAPP_TPL_OTP', 'maradha_otp'),
            'gate_otp' => env('WHATSAPP_TPL_GATE_OTP', 'maradha_gate_otp'),
            'ticket' => env('WHATSAPP_TPL_TICKET', 'ticket_confirmation'),
            'reminder' => env('WHATSAPP_TPL_REMINDER', 'event_reminder'),
            // Same parameters. Their approved text names the New Year party.
            'new_year_ticket' => env('WHATSAPP_TPL_NEW_YEAR_TICKET', 'new_year_ticket_confirmation'),
            'new_year_reminder' => env('WHATSAPP_TPL_NEW_YEAR_REMINDER', 'new_year_event_reminder'),
        ],
    ],
];
