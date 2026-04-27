<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Services\Providers\Interfaces\SmsProviderInterface;
use Asnec\Communication\App\Services\Providers\Sms\WirepickProvider;
use Illuminate\Support\Facades\Log;
use Exception;

class SmsManager
{
    protected array $providers = [];
    protected array $config;
    protected ?SmsProviderInterface $defaultProvider = null;
    protected ?SmsProviderInterface $activeProvider = null;

    public function __construct()
    {
        $this->config = config('communication.sms', []);
        $this->initializeProviders();
        $this->setDefaultProvider();
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes principales d'envoi
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer un SMS simple
     */
    public function send(string $phone, string $message, array $options = []): array
    {
        try {
            $provider = $this->getProvider($options['provider'] ?? null);

            $this->logAttempt('send', [
                'provider' => $provider->getProviderInfo()['name'],
                'phone' => $this->maskPhone($phone),
                'message_length' => strlen($message),
                'options' => array_keys($options)
            ]);

            // Validation avant envoi
            $this->validateSendRequest($phone, $message, $options);

            // Vérification des limites de débit
            $this->checkRateLimit('sms', $phone);

            // Envoi via le provider
            $result = $provider->send($phone, $message, $options);

            // Log et retour du résultat enrichi
            $enrichedResult = $this->enrichResult($result, [
                'manager' => 'SmsManager',
                'phone' => $phone,
                'message_length' => strlen($message)
            ]);

            $this->logResult('send', $enrichedResult);

            return $enrichedResult;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'SmsManager',
                'provider' => $this->activeProvider?->getProviderInfo()['name'] ?? 'unknown'
            ];

            $this->logError('send', $e, [
                'phone' => isset($phone) ? $this->maskPhone($phone) : null,
                'message_length' => isset($message) ? strlen($message) : null
            ]);

            return $error;
        }
    }

    /**
     * Envoyer des SMS en masse
     */
    public function sendBulk(array $recipients, string $message, array $options = []): array
    {
        try {
            $provider = $this->getProvider($options['provider'] ?? null);

            $this->logAttempt('sendBulk', [
                'provider' => $provider->getProviderInfo()['name'],
                'recipients_count' => count($recipients),
                'message_length' => strlen($message),
                'batch_size' => $options['batch_size'] ?? 'default'
            ]);

            // Validation en masse
            $this->validateBulkRequest($recipients, $message, $options);

            // Vérification quotas en masse
            $this->checkBulkLimits($recipients);

            // Envoi en masse via le provider
            $result = $provider->sendBulk($recipients, $message, $options);

            // Enrichissement du résultat
            $enrichedResult = $this->enrichBulkResult($result, [
                'manager' => 'SmsManager',
                'original_recipients_count' => count($recipients),
                'message_length' => strlen($message)
            ]);

            $this->logResult('sendBulk', $enrichedResult);

            return $enrichedResult;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'SmsManager',
                'provider' => $this->activeProvider?->getProviderInfo()['name'] ?? 'unknown'
            ];

            $this->logError('sendBulk', $e, [
                'recipients_count' => count($recipients ?? []),
                'message_length' => isset($message) ? strlen($message) : null
            ]);

            return $error;
        }
    }

    /**
     * Envoyer un SMS depuis un template
     */
    public function sendFromTemplate(string $phone, string $templateCode, array $variables = [], array $options = []): array
    {
        try {
            // Récupérer le service de template
            $templateService = app(TemplateService::class);

            // Rendre le template
            $message = $templateService->render($templateCode, $variables);

            // Ajouter les métadonnées du template
            $options['template_code'] = $templateCode;
            $options['template_variables'] = $variables;

            return $this->send($phone, $message, $options);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Erreur template SMS: " . $e->getMessage(),
                'data' => null,
                'manager' => 'SmsManager',
                'template_code' => $templateCode ?? null
            ];
        }
    }

    /**
     * Envoyer en masse depuis un template
     */
    public function sendBulkFromTemplate(array $recipients, string $templateCode, array $variables = [], array $options = []): array
    {
        try {
            $templateService = app(TemplateService::class);
            $message = $templateService->render($templateCode, $variables);

            $options['template_code'] = $templateCode;
            $options['template_variables'] = $variables;

            return $this->sendBulk($recipients, $message, $options);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Erreur template SMS en masse: " . $e->getMessage(),
                'data' => null,
                'manager' => 'SmsManager',
                'template_code' => $templateCode ?? null
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion des providers
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir un provider (par défaut ou spécifique)
     */
    public function getProvider(?string $providerName = null): SmsProviderInterface
    {
        if ($providerName) {
            if (!isset($this->providers[$providerName])) {
                throw new Exception("Provider SMS '{$providerName}' non trouvé");
            }
            $this->activeProvider = $this->providers[$providerName];
        } else {
            if (!$this->defaultProvider) {
                throw new Exception("Aucun provider SMS par défaut configuré");
            }
            $this->activeProvider = $this->defaultProvider;
        }

        return $this->activeProvider;
    }

    /**
     * Obtenir la liste des providers disponibles
     */
    public function getAvailableProviders(): array
    {
        $providers = [];

        foreach ($this->providers as $name => $provider) {
            $info = $provider->getProviderInfo();
            $providers[$name] = [
                'name' => $info['name'],
                'type' => $info['type'],
                'supports' => $info['supports'],
                'limits' => $info['limits'],
                'is_default' => $provider === $this->defaultProvider
            ];
        }

        return [
            'success' => true,
            'data' => $providers,
            'manager' => 'SmsManager',
            'total_providers' => count($providers)
        ];
    }

    /**
     * Changer le provider par défaut
     */
    public function setDefaultProvider(?string $providerName = null): bool
    {
        if ($providerName) {
            if (!isset($this->providers[$providerName])) {
                throw new Exception("Provider '{$providerName}' non trouvé");
            }
            $this->defaultProvider = $this->providers[$providerName];
        } else {
            $this->setDefaultProviderFromConfig();
        }

        Log::debug("SMS Provider par défaut défini", [
            'provider' => $this->defaultProvider?->getProviderInfo()['name'] ?? 'aucun',
            'manager' => 'SmsManager'
        ]);

        return $this->defaultProvider !== null;
    }

    /**
     * Tester la connexion de tous les providers
     */
    public function testAllProviders(): array
    {
        $results = [];

        foreach ($this->providers as $name => $provider) {
            try {
                $testResult = $provider->testConnection();
                $results[$name] = [
                    'provider' => $name,
                    'status' => $testResult['success'] ? 'connected' : 'failed',
                    'test_result' => $testResult,
                    'is_default' => $provider === $this->defaultProvider
                ];
            } catch (Exception $e) {
                $results[$name] = [
                    'provider' => $name,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'is_default' => $provider === $this->defaultProvider
                ];
            }
        }

        return [
            'success' => true,
            'data' => $results,
            'manager' => 'SmsManager',
            'tested_providers' => count($results)
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes d'initialisation
    |--------------------------------------------------------------------------
    */

    /**
     * Initialiser tous les providers configurés
     */
    private function initializeProviders(): void
    {
        Log::debug("SmsManager - Début initialisation providers");

        try {
            // Essayer différentes configurations possibles
            $configPaths = [
                'communication.sms.providers.wirepick',           // Structure config existante
                'communication.sms_providers.wirepick.config',   // Structure recherchée par le code original
                'asnec-communication.sms.providers.wirepick',    // Alternative
                'asnec-communication.sms.providers.wirepick'     // Autre alternative
            ];

            $wirepickConfig = null;
            $usedPath = null;

            foreach ($configPaths as $path) {
                $config = config($path);
                if (!empty($config)) {
                    $wirepickConfig = $config;
                    $usedPath = $path;
                    Log::debug("Configuration trouvée", ['path' => $path]);
                    break;
                }
            }

            if (!empty($wirepickConfig)) {
                // Adapter la configuration selon le format attendu par WirepickProvider
                $providerConfig = [
                    'outbound_sms_url' => $wirepickConfig['outbound_sms_url'] ?? $wirepickConfig['api_url'] ?? 'https://apisms.wirepick.com/httpsms/send',
                    'credentials' => [
                        'client' => $wirepickConfig['credentials']['client'] ?? $wirepickConfig['client'] ?? env('WIREPICK_CLIENT'),
                        'password' => $wirepickConfig['credentials']['password'] ?? $wirepickConfig['password'] ?? env('WIREPICK_PASSWORD')
                    ],
                    'sender_id' => $wirepickConfig['sender_id'] ?? 'ASNEC',
                    'timeout' => $wirepickConfig['timeout'] ?? 30,
                    'retry_attempts' => $wirepickConfig['retry_attempts'] ?? 3,
                    'retry_delay' => $wirepickConfig['retry_delay'] ?? 60
                ];

                // Vérifier que les credentials sont présents
                if (empty($providerConfig['credentials']['client']) || empty($providerConfig['credentials']['password'])) {
                    Log::warning("Credentials Wirepick manquants", [
                        'client' => !empty($providerConfig['credentials']['client']) ? 'OK' : 'MANQUANT',
                        'password' => !empty($providerConfig['credentials']['password']) ? 'OK' : 'MANQUANT',
                        'config_path' => $usedPath
                    ]);

                    // Essayer avec les variables d'environnement directement
                    if (env('WIREPICK_CLIENT') && env('WIREPICK_PASSWORD')) {
                        $providerConfig['credentials'] = [
                            'client' => env('WIREPICK_CLIENT'),
                            'password' => env('WIREPICK_PASSWORD')
                        ];
                        Log::debug("Utilisation des variables d'environnement pour Wirepick");
                    } else {
                        Log::error("Impossible d'initialiser Wirepick - Credentials manquants");
                        return;
                    }
                }

                $this->providers['wirepick'] = new WirepickProvider($providerConfig);

                Log::debug("Provider Wirepick initialisé avec succès", [
                    'manager' => 'SmsManager',
                    'config_path' => $usedPath,
                    'api_url' => $providerConfig['outbound_sms_url'],
                    'sender_id' => $providerConfig['sender_id']
                ]);
            } else {
                // Fallback: Essayer avec les variables d'environnement directement
                if (env('WIREPICK_CLIENT') && env('WIREPICK_PASSWORD')) {
                    $providerConfig = [
                        'outbound_sms_url' => env('WIREPICK_API_URL', 'https://apisms.wirepick.com/httpsms/send'),
                        'credentials' => [
                            'client' => env('WIREPICK_CLIENT'),
                            'password' => env('WIREPICK_PASSWORD')
                        ],
                        'sender_id' => env('WIREPICK_SENDER_ID', 'ASNEC'),
                        'timeout' => 30
                    ];

                    $this->providers['wirepick'] = new WirepickProvider($providerConfig);
                    Log::debug("Provider Wirepick initialisé via variables d'environnement");
                } else {
                    Log::warning("Aucune configuration Wirepick trouvée", [
                        'checked_paths' => $configPaths,
                        'env_client' => env('WIREPICK_CLIENT') ? 'Défini' : 'Non défini',
                        'env_password' => env('WIREPICK_PASSWORD') ? 'Défini' : 'Non défini'
                    ]);
                }
            }

            // TODO: Ajouter d'autres providers ici (Twilio, etc.)

        } catch (Exception $e) {
            Log::error("Erreur initialisation providers SMS", [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'manager' => 'SmsManager'
            ]);
        }

        Log::debug("SmsManager initialisé", [
            'providers_count' => count($this->providers),
            'providers' => array_keys($this->providers),
            'manager' => 'SmsManager'
        ]);
    }

    /**
     * Définir le provider par défaut depuis la configuration
     */
    private function setDefaultProviderFromConfig(): void
    {
        if (empty($this->providers)) {
            Log::warning("Aucun provider SMS disponible pour définir par défaut");
            return;
        }

        // Essayer de récupérer le provider par défaut depuis la config
        $defaultProviderNames = [
            config('communication.sms.default_provider'),
            config('communication.channels.sms.default_provider'),
            env('SMS_DEFAULT_PROVIDER'),
            'wirepick' // Fallback
        ];

        foreach ($defaultProviderNames as $providerName) {
            if ($providerName && isset($this->providers[$providerName])) {
                $this->defaultProvider = $this->providers[$providerName];
                $this->activeProvider = $this->defaultProvider;

                Log::debug("Provider SMS par défaut défini", [
                    'provider' => $providerName,
                    'manager' => 'SmsManager'
                ]);
                return;
            }
        }

        // Si aucun provider spécifique trouvé, prendre le premier disponible
        $this->defaultProvider = array_values($this->providers)[0];
        $this->activeProvider = $this->defaultProvider;

        $providerName = array_keys($this->providers)[0];
        Log::debug("Provider SMS par défaut auto-sélectionné", [
            'provider' => $providerName,
            'manager' => 'SmsManager'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de validation
    |--------------------------------------------------------------------------
    */

    /**
     * Valider une demande d'envoi simple
     */
    private function validateSendRequest(string $phone, string $message, array $options): void
    {
        if (empty(trim($phone))) {
            throw new Exception('Numéro de téléphone requis');
        }

        if (empty(trim($message))) {
            throw new Exception('Message requis');
        }

        // Validation du numéro via le provider actif
        if (!$this->activeProvider->validatePhone($phone)) {
            throw new Exception('Numéro de téléphone invalide');
        }

        // Vérification de la longueur du message
        $maxLength = $this->activeProvider->getProviderInfo()['limits']['max_message_length'] ?? 160;
        if (strlen($message) > $maxLength) {
            throw new Exception("Message trop long (max {$maxLength} caractères)");
        }
    }

    /**
     * Valider une demande d'envoi en masse
     */
    private function validateBulkRequest(array $recipients, string $message, array $options): void
    {
        if (empty($recipients)) {
            throw new Exception('Liste de destinataires vide');
        }

        if (empty(trim($message))) {
            throw new Exception('Message requis');
        }

        // Vérifier les limites de destinataires
        $maxRecipients = $this->activeProvider->getProviderInfo()['limits']['max_bulk_recipients'] ?? 1000;
        if (count($recipients) > $maxRecipients) {
            throw new Exception("Trop de destinataires (max {$maxRecipients})");
        }

        // Valider chaque numéro
        foreach ($recipients as $phone) {
            if (!$this->activeProvider->validatePhone($phone)) {
                Log::warning("Numéro invalide ignoré", ['phone' => $this->maskPhone($phone)]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes utilitaires
    |--------------------------------------------------------------------------
    */

    /**
     * Vérifier les limites de débit
     */
    private function checkRateLimit(string $type, string $recipient): void
    {
        // TODO: Implémenter la vérification des limites de débit
        // Pour l'instant, on passe
    }

    /**
     * Vérifier les limites d'envoi en masse
     */
    private function checkBulkLimits(array $recipients): void
    {
        // TODO: Implémenter la vérification des limites d'envoi en masse
        // Pour l'instant, on passe
    }

    /**
     * Enrichir le résultat d'un envoi simple
     */
    private function enrichResult(array $result, array $metadata): array
    {
        if (isset($result['data'])) {
            $result['data'] = array_merge($result['data'], $metadata);
        }

        return $result;
    }

    /**
     * Enrichir le résultat d'un envoi en masse
     */
    private function enrichBulkResult(array $result, array $metadata): array
    {
        if (isset($result['data'])) {
            $result['data'] = array_merge($result['data'], $metadata);

            // Ajouter des statistiques d'envoi en masse
            if (isset($result['data']['results'])) {
                $results = $result['data']['results'];
                $successful = array_filter($results, fn($r) => $r['success'] ?? false);
                $failed = array_filter($results, fn($r) => !($r['success'] ?? false));

                $result['data']['statistics'] = [
                    'total_sent' => count($results),
                    'successful' => count($successful),
                    'failed' => count($failed),
                    'success_rate' => count($results) > 0 ? round((count($successful) / count($results)) * 100, 2) : 0
                ];
            }
        }

        return $result;
    }

    /**
     * Masquer le numéro de téléphone pour les logs
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }

        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }

    /*
    |--------------------------------------------------------------------------
    | Logging uniforme
    |--------------------------------------------------------------------------
    */

    /**
     * Log des tentatives
     */
    private function logAttempt(string $action, array $data): void
    {
        Log::channel('asnec-health')->info("SmsManager - {$action} attempt", [
            'manager' => 'SmsManager',
            'action' => $action,
            'data' => $data,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log des résultats
     */
    private function logResult(string $action, array $result): void
    {
        $level = $result['success'] ? 'info' : 'warning';

        Log::channel('asnec-health')->{$level}("SmsManager - {$action} result", [
            'manager' => 'SmsManager',
            'action' => $action,
            'success' => $result['success'],
            'error' => $result['error'] ?? null,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log des erreurs
     */
    private function logError(string $action, Exception $e, array $context = []): void
    {
        Log::channel('communication')->error("SmsManager - {$action} error", [
            'manager' => 'SmsManager',
            'action' => $action,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'context' => $context,
            'timestamp' => now()->toISOString()
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de statistiques et monitoring
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir les statistiques globales SMS
     */
    public function getStatistics(array $filters = []): array
    {
        try {
            // Statistiques basiques du manager
            $stats = [
                'manager' => 'SmsManager',
                'providers' => [
                    'total' => count($this->providers),
                    'available' => array_keys($this->providers),
                    'default' => $this->defaultProvider?->getProviderInfo()['name'] ?? null
                ],
                'generated_at' => now()->toISOString()
            ];

            // Ajouter les stats du provider par défaut si disponible
            if ($this->defaultProvider) {
                $providerStats = $this->defaultProvider->getStatistics($filters);
                if ($providerStats['success']) {
                    $stats['default_provider_stats'] = $providerStats['data'];
                }
            }

            return [
                'success' => true,
                'data' => $stats,
                'error' => null
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'SmsManager'
            ];
        }
    }

    /**
     * Diagnostic complet du SmsManager
     */
    public function getDiagnostics(): array
    {
        $diagnostics = [
            'manager' => 'SmsManager',
            'status' => 'operational',
            'providers' => [],
            'config' => [
                'default_provider' => config('communication.sms.default_provider'),
                'channels_config' => config('communication.channels.sms'),
                'env_variables' => [
                    'WIREPICK_CLIENT' => env('WIREPICK_CLIENT') ? 'Défini' : 'Non défini',
                    'WIREPICK_PASSWORD' => env('WIREPICK_PASSWORD') ? 'Défini' : 'Non défini',
                    'SMS_DEFAULT_PROVIDER' => env('SMS_DEFAULT_PROVIDER', 'Non défini')
                ]
            ],
            'generated_at' => now()->toISOString()
        ];

        // Diagnostics de chaque provider
        foreach ($this->providers as $name => $provider) {
            try {
                $testResult = $provider->testConnection();
                $providerInfo = $provider->getProviderInfo();

                $diagnostics['providers'][$name] = [
                    'name' => $providerInfo['name'],
                    'status' => $testResult['success'] ? 'connected' : 'disconnected',
                    'test_result' => $testResult,
                    'features' => $providerInfo['supports'],
                    'limits' => $providerInfo['limits'],
                    'is_default' => $provider === $this->defaultProvider
                ];

            } catch (Exception $e) {
                $diagnostics['providers'][$name] = [
                    'name' => $name,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'is_default' => $provider === $this->defaultProvider
                ];
            }
        }

        // Statut global
        $hasWorkingProvider = !empty(array_filter($diagnostics['providers'], fn($p) => $p['status'] === 'connected'));
        $diagnostics['status'] = $hasWorkingProvider ? 'operational' : 'degraded';

        return [
            'success' => true,
            'data' => $diagnostics,
            'error' => null
        ];
    }
}
