<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Midtrans Credentials
    |--------------------------------------------------------------------------
    |
    | Server Key dan Client Key dapat ditemukan di Midtrans Dashboard:
    | Settings > Access Keys
    |
    | Sandbox: https://dashboard.sandbox.midtrans.com/settings/access-keys
    | Production: https://dashboard.midtrans.com/settings/access-keys
    |
    */
    'server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    'is_sanitized' => true,
    'is_3ds' => true,

    /*
    |--------------------------------------------------------------------------
    | Snap URL
    |--------------------------------------------------------------------------
    |
    | URL snap.js berbeda antara sandbox dan production.
    |
    */
    'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',
];
