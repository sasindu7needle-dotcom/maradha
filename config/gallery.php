<?php

return [
    // Sizes generated for every photo. The largest also caps hero images.
    'widths' => [480, 960, 1920],
    'quality' => 78,

    // Put past party photos and reel screenshots here, then run gallery:import.
    'past_events_path' => public_path('images/past-events'),
    'hotel_path' => public_path('images/maradha'),

    /*
     | The hotel's own photos. `php artisan gallery:download-hotel` asks for
     | confirmation that the hotel has given permission before fetching them.
     */
    'hotel_photos' => [
        'https://maradha.lk/wp-content/uploads/2026/06/PGP_4867.jpg',
        'https://maradha.lk/wp-content/uploads/2026/11/Maradha-pool.jpeg',
        'https://maradha.lk/wp-content/uploads/2026/06/ATQ05755.jpg',
        'https://maradha.lk/wp-content/uploads/2026/06/ATQ06318-Edit.jpg',
        'https://maradha.lk/wp-content/uploads/2026/07/ATQ06171-1.webp',
        'https://maradha.lk/wp-content/uploads/2026/07/ATQ05811.webp',
        'https://maradha.lk/wp-content/uploads/2026/07/391A9754-copy-e1783423931847.webp',
    ],

    // Saved unchanged into public/images/brand, under these names.
    'hotel_logos' => [
        'logo.png' => 'https://maradha.lk/wp-content/uploads/2026/06/Logo-new-Transparent.png',
        'logo-white.png' => 'https://maradha.lk/wp-content/uploads/2026/06/HOTEL-Mardha-logos-white-1-1.png',
        'favicon.png' => 'https://maradha.lk/wp-content/uploads/2026/09/cropped-cropped-maradha-fav-1-270x270.png',
    ],
];
