<?php

return [
    'admin_name' => env('ADMIN_NAME', 'Tsiahjiuzhi Admin'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@luckycookie.test'),
    'admin_password' => env('ADMIN_PASSWORD', 'password'),
    'delivery_fee' => max(0, (float) env('DELIVERY_FEE', 8)),
    'chip' => [
        'api_url' => env('CHIP_API_URL', 'https://gate.chip-in.asia'),
        'api_key' => env('CHIP_API_KEY'),
        'brand_id' => env('CHIP_BRAND_ID'),
        'callback_url' => env('CHIP_CALLBACK_URL'),
        'ready' => (bool) env('CHIP_API_KEY') && (bool) env('CHIP_BRAND_ID'),
    ],
];
