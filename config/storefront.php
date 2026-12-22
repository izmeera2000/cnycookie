<?php

$faceToFaceQrImage = trim((string) env('FACE_TO_FACE_QR_IMAGE'));
$qrOverridePath = storage_path('app/face-to-face-qr.json');

if (is_file($qrOverridePath)) {
    $qrOverride = json_decode((string) file_get_contents($qrOverridePath), true);
    $overrideImage = is_array($qrOverride) ? trim((string) ($qrOverride['image'] ?? '')) : '';

    if ($overrideImage !== '' && str_starts_with($overrideImage, 'images/') && is_file(public_path($overrideImage))) {
        $faceToFaceQrImage = $overrideImage;
    }
}

return [
    'admin_name' => env('ADMIN_NAME', 'Tsiahjiuzhi Admin'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@luckycookie.test'),
    'admin_password' => env('ADMIN_PASSWORD', 'password'),
    'admin_accounts' => [
        [
            'name' => env('ADMIN_NAME', 'Tsiahjiuzhi Admin'),
            'email' => env('ADMIN_EMAIL', 'admin@luckycookie.test'),
            'password' => env('ADMIN_PASSWORD', 'password'),
        ],
        [
            'name' => env('ADMIN_2_NAME', 'Tsiahjiuzhi Admin 2'),
            'email' => env('ADMIN_2_EMAIL', 'admin2@luckycookie.test'),
            'password' => env('ADMIN_2_PASSWORD', 'password'),
        ],
        [
            'name' => env('ADMIN_3_NAME', 'Tsiahjiuzhi Admin 3'),
            'email' => env('ADMIN_3_EMAIL', 'admin3@luckycookie.test'),
            'password' => env('ADMIN_3_PASSWORD', 'password'),
        ],
    ],
    'delivery_fee' => max(0, (float) env('DELIVERY_FEE', 8)),
    'face_to_face_qr_image' => $faceToFaceQrImage,
    'chip' => [
        'api_url' => trim((string) env('CHIP_API_URL', 'https://gate.chip-in.asia')),
        'api_key' => trim((string) env('CHIP_API_KEY')),
        'brand_id' => trim((string) env('CHIP_BRAND_ID')),
        'callback_url' => trim((string) env('CHIP_CALLBACK_URL')),
        'ready' => trim((string) env('CHIP_API_KEY')) !== '' && trim((string) env('CHIP_BRAND_ID')) !== '',
    ],
];
