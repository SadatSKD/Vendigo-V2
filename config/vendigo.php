<?php

/*
|--------------------------------------------------------------------------
| Vendigo settings that are not secrets. Secrets and switches live in .env.
|--------------------------------------------------------------------------
| `defaults` are the last fallback of SettingsService (company setting -> platform setting -> here).
*/

return [

    // Which implementation each external API uses. fake works with no keys.
    'drivers' => [
        'payment' => env('PAYMENT_DRIVER', 'fake'),        // fake | sslcommerz  (Member 2)
        'directions' => env('DIRECTIONS_DRIVER', 'fake'),  // fake | google       (Member 3)
        'sheets' => env('SHEETS_DRIVER', 'fake'),          // fake | google       (Member 4)
    ],

    'maps_key' => env('MAPS_KEY'),

    'sslcommerz' => [
        'store_id' => env('SSLCOMMERZ_STORE_ID'),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
        'sandbox' => env('SSLCOMMERZ_SANDBOX', true),
    ],

    'google_service_account_json' => env('GOOGLE_SERVICE_ACCOUNT_JSON', 'storage/app/google-service-account.json'),

    'simulator' => [
        'url' => env('SIMULATOR_URL', 'http://localhost:8001'),
        'key' => env('SIMULATOR_KEY', 'demo-simulator-key'),
    ],

    // Fallback values for settings (see SettingsService).
    'defaults' => [
        'low_stock_threshold' => 3,       // units, per slot
        'offline_after_hours' => 6,       // no machine report for this long => offline
        'application_fee' => 500,         // BDT
        'renewal_fee' => 1000,            // BDT
        'authority_period_days' => 360, // length of a machine authority
        'authority_months' => 12,         // legacy fallback for existing installations
        'renewal_reminder_days' => [30, 7],
    ],

    // Product and logo images may be Cloudinary public ids (cld:...). Only the cloud name is needed to display them; upload keys stay in .env.
    // Uploads (product photos) are signed on the server with the key and secret, which never reach the browser.
    'cloudinary' => [
        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
        'api_key' => env('CLOUDINARY_API_KEY'),
        'api_secret' => env('CLOUDINARY_API_SECRET'),
        'folder' => env('CLOUDINARY_FOLDER', 'vendigo/products'),
    ],

    'currency' => 'BDT',
];
