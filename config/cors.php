<?php

return [
    'paths' => [
        'api/*',
        'oauth/*',           // ✅ Important pour Passport
        'sanctum/csrf-cookie'
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'], // Accepte toutes les origines temporairement

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => true,
];
