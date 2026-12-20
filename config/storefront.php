<?php

return [
    'admin_name' => env('ADMIN_NAME', 'Tsiahjiuzhi Admin'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@luckycookie.test'),
    'admin_password' => env('ADMIN_PASSWORD', 'password'),
    'delivery_fee' => max(0, (float) env('DELIVERY_FEE', 8)),
    'face_to_face_qr_image' => trim((string) env('FACE_TO_FACE_QR_IMAGE')),
    'chip' => [
        'api_url' => trim((string) env('CHIP_API_URL', 'https://gate.chip-in.asia')),
        'api_key' => trim((string) env('CHIP_API_KEY')),
        'brand_id' => trim((string) env('CHIP_BRAND_ID')),
        'callback_url' => trim((string) env('CHIP_CALLBACK_URL')),
        'ready' => trim((string) env('CHIP_API_KEY')) !== '' && trim((string) env('CHIP_BRAND_ID')) !== '',
    ],
];
