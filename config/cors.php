<?php

return [
    'paths' => [
        'api/*',
        'oauth/*',           // ✅ Important pour Passport
        'sanctum/csrf-cookie',
        'authentification/*',
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'https://gestion.asnecit.com',
        'https://erp.asnecit.com',
        'http://localhost:3000',
        'http://localhost:3001',
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => true,
];
