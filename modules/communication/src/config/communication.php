<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuration Générale Communication
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Canaux de communication activés
    |--------------------------------------------------------------------------
    */
    'channels' => [
        'sms' => [
            'enabled' => env('SMS_ENABLED', true),
            'default_provider' => env('SMS_DEFAULT_PROVIDER', 'wirepick'),
            'queue' => env('SMS_QUEUE', 'sms'),
        ],
        'email' => [
            'enabled' => env('EMAIL_ENABLED', true),
            'default_provider' => env('EMAIL_DEFAULT_PROVIDER', 'smtp'),
            'queue' => env('EMAIL_QUEUE', 'email'),
        ],
        'push' => [
            'enabled' => env('PUSH_ENABLED', false),
            'default_provider' => env('PUSH_DEFAULT_PROVIDER', 'firebase'),
            'queue' => env('PUSH_QUEUE', 'push'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fournisseurs SMS
    |--------------------------------------------------------------------------
    */
    'sms_providers' => [
        'wirepick' => [
            'name' => 'Wirepick',
            'class' => \Asnec\Communication\App\Services\Providers\Sms\WirepickProvider::class,
            'enabled' => env('WIREPICK_ENABLED', true),
            'priority' => 1,
            'config' => [
                'api_url' => env('WIREPICK_API_URL', 'https://apisms.wirepick.com/httpsms/send'),
                'client' => env('WIREPICK_CLIENT', 'Prosper'),
                'password' => env('WIREPICK_PASSWORD', 'WirePlkou++@U'),
                'sender_id' => env('WIREPICK_SENDER_ID', 'ASNEC'),
                'timeout' => 30,
                'method' => 'POST', // GET ou POST selon la documentation WirePick
                'retry_attempts' => 3,
                'retry_delay' => 60
            ],
            'supports' => [
                'sms',
                'flash_sms',
                'scheduling',
                'bulk',
                'status_check',
                'balance_check',
                'unicode',
                'international_numbers'
            ],
            'limits' => [
                'per_minute' => 60,
                'per_hour' => 1000,
                'per_day' => 10000,
                'max_message_length' => 160,
                'max_bulk_recipients' => 1000,
                'batch_size' => 50,
                'batch_delay_seconds' => 1
            ],
            'features' => [
                'flash_sms' => true,
                'unicode' => true,
                'scheduling' => true,
                'bulk_sending' => true,
                'xml_response' => true,
                'status_tracking' => true,
                'balance_check' => true
            ],
            'pricing' => [
                'currency' => 'EUR',
                'cost_per_sms' => 0.05
            ]
        ],

        'twilio' => [
            'name' => 'Twilio',
            'class' => \Asnec\Communication\App\Services\Providers\Sms\TwilioProvider::class,
            'enabled' => env('TWILIO_ENABLED', false),
            'priority' => 2,
            'config' => [
                'account_sid' => env('TWILIO_ACCOUNT_SID'),
                'auth_token' => env('TWILIO_AUTH_TOKEN'),
                'from' => env('TWILIO_FROM'),
                'timeout' => 30,
            ],
            'supports' => ['sms', 'mms'],
            'limits' => [
                'per_minute' => 100,
                'per_hour' => 2000,
                'per_day' => 20000,
            ]
        ],

        /*'infobip' => [
            'name' => 'Infobip',
            'class' => \Modules\Communication\Services\Providers\Sms\InfobipProvider::class,
            'enabled' => env('INFOBIP_ENABLED', false),
            'priority' => 3,
            'config' => [
                'api_key' => env('INFOBIP_API_KEY'),
                'base_url' => env('INFOBIP_BASE_URL', 'https://api.infobip.com'),
                'sender' => env('INFOBIP_SENDER', 'HOPITAL'),
                'timeout' => 30,
            ],
            'supports' => ['sms', 'voice'],
            'limits' => [
                'per_minute' => 200,
                'per_hour' => 5000,
                'per_day' => 50000,
            ]
        ],*/
    ],

    /*
    |--------------------------------------------------------------------------
    | Fournisseurs Email
    |--------------------------------------------------------------------------
    */
    /*'email_providers' => [
        'smtp' => [
            'name' => 'SMTP',
            'class' => \Modules\Communication\Services\Providers\Email\SmtpProvider::class,
            'enabled' => env('MAIL_SMTP_ENABLED', true),
            'priority' => 1,
            'config' => [
                'host' => env('MAIL_HOST'),
                'port' => env('MAIL_PORT', 587),
                'username' => env('MAIL_USERNAME'),
                'password' => env('MAIL_PASSWORD'),
                'encryption' => env('MAIL_ENCRYPTION', 'tls'),
                'from_address' => env('MAIL_FROM_ADDRESS'),
                'from_name' => env('MAIL_FROM_NAME', 'Hôpital'),
            ],
            'supports' => ['email', 'attachments'],
            'limits' => [
                'per_minute' => 30,
                'per_hour' => 500,
                'per_day' => 5000,
            ]
        ],

        'sendgrid' => [
            'name' => 'SendGrid',
            'class' => \Modules\Communication\Services\Providers\Email\SendGridProvider::class,
            'enabled' => env('SENDGRID_ENABLED', false),
            'priority' => 2,
            'config' => [
                'api_key' => env('SENDGRID_API_KEY'),
                'from_address' => env('SENDGRID_FROM_ADDRESS'),
                'from_name' => env('SENDGRID_FROM_NAME', 'Hôpital'),
            ],
            'supports' => ['email', 'templates', 'tracking'],
            'limits' => [
                'per_minute' => 200,
                'per_hour' => 10000,
                'per_day' => 100000,
            ]
        ],

        'mailgun' => [
            'name' => 'Mailgun',
            'class' => \Modules\Communication\Services\Providers\Email\MailgunProvider::class,
            'enabled' => env('MAILGUN_ENABLED', false),
            'priority' => 3,
            'config' => [
                'domain' => env('MAILGUN_DOMAIN'),
                'secret' => env('MAILGUN_SECRET'),
                'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
                'from_address' => env('MAILGUN_FROM_ADDRESS'),
                'from_name' => env('MAILGUN_FROM_NAME', 'Hôpital'),
            ],
            'supports' => ['email', 'tracking', 'analytics'],
            'limits' => [
                'per_minute' => 150,
                'per_hour' => 8000,
                'per_day' => 80000,
            ]
        ],
    ],*/

    /*
    |--------------------------------------------------------------------------
    | Fournisseurs Push
    |--------------------------------------------------------------------------
    */
    /*'push_providers' => [
        'firebase' => [
            'name' => 'Firebase',
            'class' => \Modules\Communication\Services\Providers\Push\FirebaseProvider::class,
            'enabled' => env('FIREBASE_ENABLED', false),
            'priority' => 1,
            'config' => [
                'server_key' => env('FIREBASE_SERVER_KEY'),
                'sender_id' => env('FIREBASE_SENDER_ID'),
                'project_id' => env('FIREBASE_PROJECT_ID'),
            ],
            'supports' => ['push', 'data', 'topics'],
            'limits' => [
                'per_minute' => 1000,
                'per_hour' => 50000,
                'per_day' => 1000000,
            ]
        ],

        'onesignal' => [
            'name' => 'OneSignal',
            'class' => \Modules\Communication\Services\Providers\Push\OneSignalProvider::class,
            'enabled' => env('ONESIGNAL_ENABLED', false),
            'priority' => 2,
            'config' => [
                'app_id' => env('ONESIGNAL_APP_ID'),
                'api_key' => env('ONESIGNAL_API_KEY'),
                'user_auth_key' => env('ONESIGNAL_USER_AUTH_KEY'),
            ],
            'supports' => ['push', 'segments', 'analytics'],
            'limits' => [
                'per_minute' => 500,
                'per_hour' => 25000,
                'per_day' => 500000,
            ]
        ],
    ],*/

    /*
    |--------------------------------------------------------------------------
    | Configuration des files d'attente
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'enabled' => env('COMMUNICATION_QUEUE_ENABLED', true),
        'connection' => env('COMMUNICATION_QUEUE_CONNECTION', 'redis'),
        'default_queue' => env('COMMUNICATION_QUEUE_NAME', 'communications'),
        'failed_queue' => env('COMMUNICATION_FAILED_QUEUE', 'failed_communications'),
        'max_attempts' => 3,
        'retry_delay' => 300, // 5 minutes
        'timeout' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration de la planification
    |--------------------------------------------------------------------------
    */
    'scheduling' => [
        'enabled' => true,
        'check_interval' => 60, // Vérification toutes les minutes
        'batch_size' => 100, // Nombre de communications traitées par batch
        'max_attempts' => 3,
        'retry_delay' => 300,
        'working_hours' => [
            'enabled' => true,
            'start' => '08:00',
            'end' => '18:00',
            'timezone' => env('APP_TIMEZONE', 'UTC'),
        ],
        'working_days' => [1, 2, 3, 4, 5], // Lundi à vendredi
        'emergency_override' => true, // Autorise les envois d'urgence H24
    ],

    /*
    |--------------------------------------------------------------------------
    | Limitation de débit global
    |--------------------------------------------------------------------------
    */
    'rate_limiting' => [
        'enabled' => true,
        'global_limits' => [
            'per_minute' => 300,
            'per_hour' => 5000,
            'per_day' => 50000,
        ],
        'user_limits' => [
            'per_minute' => 10,
            'per_hour' => 100,
            'per_day' => 500,
        ],
        'cache_store' => env('RATE_LIMIT_CACHE_STORE', 'redis'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration des campagnes
    |--------------------------------------------------------------------------
    */
    'campaigns' => [
        'enabled' => true,
        'batch_size' => 50, // Communications par batch dans une campagne
        'delay_between_batches' => 30, // secondes
        'max_recipients' => 10000,
        'require_approval' => true, // Approbation requise pour > 100 destinataires
        'approval_threshold' => 100,
        'auto_cleanup_days' => 90, // Suppression auto des campagnes anciennes
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration du logging
    |--------------------------------------------------------------------------
    */
    'logging' => [
        'enabled' => true,
        'channel' => env('COMMUNICATION_LOG_CHANNEL', 'communication'),
        'log_successful' => true,
        'log_failed' => true,
        'log_delivery_reports' => true,
        'retention_days' => 90,
        'detailed_logs' => env('COMMUNICATION_DETAILED_LOGS', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration de la sécurité
    |--------------------------------------------------------------------------
    */
    'security' => [
        'encrypt_messages' => env('COMMUNICATION_ENCRYPT_MESSAGES', false),
        'mask_phone_in_logs' => true,
        'mask_email_in_logs' => true,
        'gdpr_compliance' => true,
        'consent_required' => true,
        'opt_out_keyword' => 'STOP',
        'opt_in_keyword' => 'START',
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration des webhooks
    |--------------------------------------------------------------------------
    */
    'webhooks' => [
        'enabled' => true,
        'delivery_reports' => true,
        'signature_verification' => true,
        'timeout' => 10,
        'max_retries' => 3,
        'retry_delay' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Messages par défaut
    |--------------------------------------------------------------------------
    */
    'default_messages' => [
        'failed_delivery' => 'Échec de livraison du message.',
        'invalid_recipient' => 'Destinataire invalide.',
        'service_unavailable' => 'Service de communication temporairement indisponible.',
        'quota_exceeded' => 'Quota d\'envoi dépassé. Veuillez réessayer plus tard.',
        'provider_error' => 'Erreur du fournisseur de service.',
        'rate_limit_exceeded' => 'Limite de débit dépassée.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration de fallback
    |--------------------------------------------------------------------------
    */
    'fallback' => [
        'enabled' => true,
        'strategy' => 'priority', // priority, round_robin, random
        'max_provider_failures' => 3,
        'failure_timeout' => 1800, // 30 minutes avant de réessayer un provider
        'circuit_breaker' => [
            'enabled' => true,
            'failure_threshold' => 5,
            'timeout' => 300, // 5 minutes
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Intégrations avec d'autres modules
    |--------------------------------------------------------------------------
    */
    /*'integrations' => [
        'user_model' => \Modules\Users\App\Models\User::class,
        'patient_model' => \App\Models\Patient::class, // À adapter selon votre modèle
        'appointment_model' => \Modules\Consultations\App\Models\Consultation::class,
        'permissions' => [
            'send_sms' => 'communication.sms.send',
            'send_email' => 'communication.email.send',
            'send_push' => 'communication.push.send',
            'manage_campaigns' => 'communication.campaigns.manage',
            'view_logs' => 'communication.logs.view',
            'manage_templates' => 'communication.templates.manage',
        ],
    ],*/
    "sms" => [
        "providers" => [
            "wirepick" => [
                "outbound_sms_url" => "https://apisms.wirepick.com/httpsms/send",
                "credentials" => [
                    "client" => env('WIREPICK_CLIENT', 'Prosper'),
                    "password" => env('WIREPICK_PASSWORD', 'WirePlkou++@U')
                ],
                "sender_id" => env('WIREPICK_SENDER_ID', 'ASNEC-IT'),
                "timeout" => 30
            ]
        ],
        "default_provider" => "wirepick"
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuration de développement
    |--------------------------------------------------------------------------
    */
    'development' => [
        'fake_delivery' => env('COMMUNICATION_FAKE_DELIVERY', false),
        'log_all_requests' => env('COMMUNICATION_LOG_ALL_REQUESTS', false),
        'test_mode' => env('COMMUNICATION_TEST_MODE', false),
        'test_recipients' => [
            'sms' => env('TEST_SMS_RECIPIENT'),
            'email' => env('TEST_EMAIL_RECIPIENT'),
        ],
    ],
];
