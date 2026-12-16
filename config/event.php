<?php

/*
|--------------------------------------------------------------------------
| Event details
|--------------------------------------------------------------------------
| Defaults for the event, read through App\Services\EventDetails (never
| call config('event.*') directly, or admin overrides will be missed).
| A blank value means "not confirmed yet" and is never shown to guests.
|
| The plain keys are the Christmas party's. The New Year party's are in
| 'new_year' below. Keys it leaves out are either the hotel's own details,
| which both share, or apply to the whole site.
*/

return [
    'name' => env('EVENT_NAME', 'Christmas Party'),
    'subtitle' => env('EVENT_SUBTITLE'),
    'date' => env('EVENT_DATE'),               // YYYY-MM-DD
    'start_time' => env('EVENT_START_TIME'),   // 24h HH:MM, Asia/Colombo
    'end_time' => env('EVENT_END_TIME'),       // may be after midnight
    'venue' => env('EVENT_VENUE'),
    'dress_code' => env('EVENT_DRESS_CODE'),
    'lineup' => env('EVENT_LINEUP'),
    'capacity' => env('EVENT_CAPACITY'),
    // Full terms and refund policy, as plain text. Shown on /terms.
    'terms' => null,

    // Short text under the date on the landing page.
    'hero_text' => null,

    // Switches in Admin > Settings. Turning sales off doesn't affect seats already on hold.
    'sales_open' => true,
    'reminders_enabled' => true,
    // A notice across the public site. Blank hides it.
    'banner' => null,

    // Lets the gate practise with tickets before the day. Ignored in production.
    'gate_any_day' => (bool) env('GATE_ANY_DAY', false),

    'currency' => 'LKR',
    'reference_prefix' => 'MRX26', // ticket references: MRX26-XXXX-XXXX

    'hotel_tagline' => 'The City Talks. The Ocean Listens.',

    'venue_short' => 'Sky Yard, MaRadha Colombo',

    'contact_phone' => env('EVENT_CONTACT_PHONE'),
    'contact_whatsapp' => env('EVENT_CONTACT_WHATSAPP'),
    'contact_email' => env('EVENT_CONTACT_EMAIL'),

    'social_facebook' => env('EVENT_SOCIAL_FB'),
    'social_instagram' => env('EVENT_SOCIAL_IG'),
    'social_tiktok' => env('EVENT_SOCIAL_TIKTOK'),
    'reel_url' => env('EVENT_REEL_URL'),

    // App\Enums\Party::NewYear, at /new-year.
    'new_year' => [
        'name' => env('NEW_YEAR_NAME', 'New Year Party'),
        'subtitle' => env('NEW_YEAR_SUBTITLE'),
        'date' => env('NEW_YEAR_DATE'),
        'start_time' => env('NEW_YEAR_START_TIME'),
        'end_time' => env('NEW_YEAR_END_TIME'),
        'venue' => env('NEW_YEAR_VENUE'), // blank: the same as Christmas
        'dress_code' => env('NEW_YEAR_DRESS_CODE'),
        'lineup' => env('NEW_YEAR_LINEUP'),
        'capacity' => env('NEW_YEAR_CAPACITY'),
        'terms' => null,
        'hero_text' => null,
        'sales_open' => true,
        'reminders_enabled' => true,
        'banner' => null,
        'reference_prefix' => 'MRN27', // ticket references: MRN27-XXXX-XXXX
        'reel_url' => env('NEW_YEAR_REEL_URL'),
    ],
];
