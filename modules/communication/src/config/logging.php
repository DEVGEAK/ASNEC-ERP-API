<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuration des canaux de log pour le module Communication
    |--------------------------------------------------------------------------
    */

    'channels' => [
        'communication' => [
            'driver' => 'daily',
            'path' => storage_path('logs/communication.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => 14,
        ],
    ],
]; 