<?php

return [
    'name' => env('APP_NAME', 'Laravel'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'timezone' => 'UTC',

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    'admin_password' => env('ADMIN_PASSWORD', ''),
    'admin_password_hash' => env('ADMIN_PASSWORD_HASH', ''),
    'support_email' => env('SUPPORT_EMAIL', ''),
    'contact_to' => env('CONTACT_TO', ''),
    'currency' => env('AD_CURRENCY', 'MMK'),
    'lead_window_days' => (int) env('LEAD_WINDOW_DAYS', 30),
    'backup_disk' => env('BACKUP_DISK', 'local'),
    'backup_keep' => (int) env('BACKUP_KEEP', 14),
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),
];
