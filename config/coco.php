<?php

return [
    "url"=> env('APP_URL', ''),
    'locale' => env('APP_LOCALE', 'en'),
    'name' => env('APP_NAME', default: 'COCO'),
    'api_version'=> env('API_VERSION','v1'),
    'timezone' => 'UTC',

    // Database prefix for multi-tenant databases
    'database_prefix' => env('DATABASE_PREFIX', 'cocoty_'),

    // Migrations paths for multi-tenant databases
    'migrations_path' => [
        'database/migrations',
        '/../coco-core/database/migrations',
        '/../finance-module/database/migrations',
        '/../loan-module/database/migrations',
    ],
];
