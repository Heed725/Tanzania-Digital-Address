<?php

return [
    'default' => env('SMS_DRIVER', 'log'),
    'driver' => env('SMS_DRIVER', 'log'), // Backward-compatible alias.
    'drivers' => [
        'log' => [],
        'beem' => [
            'api_key' => env('BEEM_SMS_API_KEY'),
            'secret_key' => env('BEEM_SMS_SECRET_KEY'),
            'sender_id' => env('BEEM_SMS_SENDER_ID'),
            'base_url' => env('BEEM_SMS_BASE_URL'),
        ],
    ],
];
