<?php

return [
    // How long seats are kept while the guest pays.
    'hold_minutes' => 15,

    // Show an optional NIC / passport field on the details step.
    'ask_nic' => (bool) env('BOOKING_ASK_NIC', false),

    // Discount codes: a field on the details step, and Admin > Promo codes.
    'promo_codes' => (bool) env('BOOKING_PROMO_CODES', false),

    'default_country' => 'LK',

    /*
     | Countries in the phone number list, as ISO codes. Guests from anywhere else
     | can type their full number starting with +.
     */
    'countries' => [
        'LK' => 'Sri Lanka', 'AU' => 'Australia', 'AT' => 'Austria', 'BH' => 'Bahrain', 'BD' => 'Bangladesh',
        'BE' => 'Belgium', 'CA' => 'Canada', 'CN' => 'China', 'CZ' => 'Czechia', 'DK' => 'Denmark',
        'FI' => 'Finland', 'FR' => 'France', 'DE' => 'Germany', 'HK' => 'Hong Kong', 'IN' => 'India',
        'ID' => 'Indonesia', 'IE' => 'Ireland', 'IL' => 'Israel', 'IT' => 'Italy', 'JP' => 'Japan',
        'KW' => 'Kuwait', 'MY' => 'Malaysia', 'MV' => 'Maldives', 'NP' => 'Nepal', 'NL' => 'Netherlands',
        'NZ' => 'New Zealand', 'NO' => 'Norway', 'OM' => 'Oman', 'PK' => 'Pakistan', 'PH' => 'Philippines',
        'PL' => 'Poland', 'QA' => 'Qatar', 'RU' => 'Russia', 'SA' => 'Saudi Arabia', 'SG' => 'Singapore',
        'ZA' => 'South Africa', 'KR' => 'South Korea', 'ES' => 'Spain', 'SE' => 'Sweden', 'CH' => 'Switzerland',
        'TH' => 'Thailand', 'AE' => 'United Arab Emirates', 'GB' => 'United Kingdom', 'US' => 'United States', 'VN' => 'Vietnam',
    ],
];
