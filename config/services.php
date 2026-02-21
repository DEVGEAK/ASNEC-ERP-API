<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAI
    |--------------------------------------------------------------------------
    |
    | Deux clés distinctes selon l'environnement :
    |   OPENAI_API_KEY=sk-prod-...     → utilisée en production (APP_ENV=production)
    |   OPENAI_API_KEY_DEV=sk-dev-...  → utilisée partout ailleurs (local, staging…)
    |
    | L'OpenAIService sélectionne automatiquement la bonne clé via app()->environment().
    |
    */
    'openai' => [
        'api_key'     => env('OPENAI_API_KEY'),
        'api_key_dev' => env('OPENAI_API_KEY_DEV'),
    ],

];
