<?php

return [
    'currency' => env('DWIFI_CURRENCY', 'NGN'),
    'display_timezone' => env('APP_DISPLAY_TIMEZONE', 'Africa/Lagos'),
    'node_mode' => env('DWIFI_NODE_MODE', 'local'),
    'router_driver' => env('DWIFI_ROUTER_DRIVER', 'mock'), // 'mock' or 'routeros'
    'portal_url' => env('DWIFI_PORTAL_URL', 'http://192.168.88.252:8000'),
    'support_phone' => env('DWIFI_SUPPORT_PHONE', '08179371592'),
    'whatsapp_phone' => env('DWIFI_WHATSAPP_PHONE', '08179371592'),
    'network_name' => env('DWIFI_NETWORK_NAME', 'D.WIFI'),
    'high_value_transfer_kobo' => (int) env('DWIFI_HIGH_VALUE_TRANSFER_KOBO', 5000000), // ₦50,000

    'sync' => [
        'cloud_url' => env('DWIFI_SYNC_CLOUD_URL', ''),
        'api_token' => env('DWIFI_SYNC_API_TOKEN', ''),
    ],

    'paystack' => [
        'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
        'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', ''),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    ],
];

