<?php

return [
    'paths' => ['api/*', '*/api/*', 'map/*', 'layers', 'layers/*', '*/layers/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_unique([
        'https://dautuhanoi.hanoi.gov.vn',
        'https://www.dautuhanoi.hanoi.gov.vn',
        'https://test.hanoiinvestment.com',
        env('APP_URL'),
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'X-Requested-With', 'Authorization', 'X-CSRF-TOKEN', 'Accept'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => true,
];
