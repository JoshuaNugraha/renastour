<?php

declare(strict_types=1);

return [
    'merchant_id' => (string) env('MIDTRANS_MERCHANT_ID', ''),
    'client_key' => (string) env('MIDTRANS_CLIENT_KEY', ''),
    'server_key' => (string) env('MIDTRANS_SERVER_KEY', ''),
    'signature_secret_key' => (string) env('MIDTRANS_SIGNATURE_SECRET_KEY', ''),
    'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    'is_sanitized' => filter_var(env('MIDTRANS_IS_SANITIZED', true), FILTER_VALIDATE_BOOLEAN),
    'is_3ds' => filter_var(env('MIDTRANS_IS_3DS', true), FILTER_VALIDATE_BOOLEAN),
    'snap_url' => env('MIDTRANS_SNAP_URL'),
    'snap_js_url' => env('MIDTRANS_SNAP_JS_URL'),
    'api_base_url' => env('MIDTRANS_API_BASE_URL'),
    'connect_timeout' => (int) env('MIDTRANS_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('MIDTRANS_TIMEOUT', 15),
    'expiry_duration_minutes' => (int) env('MIDTRANS_EXPIRY_MINUTES', 1440),
];
