<?php

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_filter(array_merge(
        array_map(
            fn (string $origin) => rtrim(trim($origin), '/'),
            explode(',', (string) env('FRONTEND_URL', 'http://127.0.0.1:5173'))
        ),
        [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
            'https://carrental-shop.netlify.app',
        ]
    )))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
