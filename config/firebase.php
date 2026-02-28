<?php

return [
    'firestore' => [
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'database' => env('FIREBASE_DATABASE', '(default)'),
    ],
    'realtime' => [
        'collection' => env('FIREBASE_REALTIME_COLLECTION', 'realtime_events'),
        'ttl_seconds' => (int) env('FIREBASE_REALTIME_TTL_SECONDS', 3600),
        'publish_enabled' => env('FIREBASE_REALTIME_PUBLISH_ENABLED', true),
    ],
];
