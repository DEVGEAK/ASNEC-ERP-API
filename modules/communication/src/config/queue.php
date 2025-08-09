<?php
// Ajoutez ceci dans config/queue.php

return [
    'default' => env('QUEUE_CONNECTION', 'sync'),

    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => 90,
            'block_for' => null,
            'after_commit' => false,
        ],

        // Configuration spéciale pour les SMS
        'sms' => [
            'driver' => 'database', // ou 'redis'
            'table' => 'jobs',
            'queue' => 'sms',
            'retry_after' => 90,
            'after_commit' => false,
        ],
    ],

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database'),
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],

];

// Dans votre .env, ajoutez :
/*
QUEUE_CONNECTION=database
# ou pour Redis: QUEUE_CONNECTION=redis

# Configuration spécifique SMS
*/
