<?php
namespace Asnec\Communication\App\Services\Providers\Abstracts;

use Asnec\Communication\App\Services\Providers\Interfaces\SmsProviderInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Exception;

abstract class AbstractSmsProvider implements SmsProviderInterface
{
    protected array $config;
    protected string $providerName;
    protected array $defaultOptions;

    /**
     * Constructeur commun
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        $this->providerName = static::getProviderName();
        $this->defaultOptions = $this->getDefaultOptions();

        $this->validateConfig();
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes abstraites à implémenter par les providers concrets
    |--------------------------------------------------------------------------
    */

    /**
     * Nom du provider (wirepick, twilio, etc.)
     */
    abstract protected static function getProviderName(): string;

    /**
     * Options par défaut du provider
     */
    abstract protected function getDefaultOptions(): array;

    /**
     * Construire les données de requête spécifiques au provider
     */
    abstract protected function buildRequestData(string $phone, string $message, array $options): array;

    /**
     * Envoyer la requête vers l'API du provider
     */
    abstract protected function sendRequest(array $requestData): array;

    /**
     * Parser la réponse du provider
     */
    abstract protected function parseResponse(array $response): array;

    /**
     * Construire requête de vérification de statut
     */
    abstract protected function buildStatusRequest(string $messageId): array;

    /**
     * Parser la réponse de statut
     */
    abstract protected function parseStatusResponse(array $response): array;

    /**
     * Implémenter getBalance() spécifique au provider
     */
    abstract public function getBalance(): array;

    /*
    |--------------------------------------------------------------------------
    | Implémentation commune des méthodes de l'interface
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer un SMS simple
     */
    public function send(string $phone, string $message, array $options = []): array
    {
        try {
            // Validation des entrées
            $this->validatePhone($phone);
            $this->validateMessage($message);

            // Formatage du numéro
            $phone = $this->formatPhone($phone);

            // Merge des options avec les valeurs par défaut
            $options = array_merge($this->defaultOptions, $options);

            // Log de tentative d'envoi
            $this->logAttempt('send', [
                'phone' => $this->maskPhone($phone),
                'message_length' => strlen($message),
                'options' => array_keys($options)
            ]);

            // Construction de la requête spécifique au provider
            $requestData = $this->buildRequestData($phone, $message, $options);

            // Envoi de la requête avec retry automatique
            $response = $this->sendRequest($requestData);

            // Analyse de la réponse
            $result = $this->parseResponse($response);

            // Ajout des métadonnées
            $result['provider'] = $this->providerName;
            $result['phone'] = $phone;
            $result['message'] = $message;

            // Log du résultat
            $this->logResult('send', $result, [
                'phone' => $this->maskPhone($phone),
                'message_length' => strlen($message)
            ]);

            return $result;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => $this->providerName,
                'phone' => $phone ?? null,
                'message' => $message ?? null
            ];

            $this->logError('send', $e, [
                'phone' => isset($phone) ? $this->maskPhone($phone) : null,
                'message_length' => isset($message) ? strlen($message) : null,
                'options' => $options
            ]);

            return $error;
        }
    }

    /**
     * Envoyer des SMS en masse avec gestion intelligente par lots
     */
    public function sendBulk(array $recipients, string $message, array $options = []): array
    {
        try {
            // Validation du message
            $this->validateMessage($message);

            if (empty($recipients)) {
                throw new Exception('Liste de destinataires vide');
            }

            // Configuration des lots
            $batchSize = $options['batch_size'] ?? $this->getBatchSize();
            $delay = $options['delay_between_batches'] ?? $this->getBatchDelay();

            // Nettoyage et validation des numéros
            $validRecipients = [];
            $invalidRecipients = [];

            foreach ($recipients as $phone) {
                if ($this->validatePhone($phone)) {
                    $validRecipients[] = $this->formatPhone($phone);
                } else {
                    $invalidRecipients[] = $phone;
                }
            }

            $totalRecipients = count($recipients);
            $validCount = count($validRecipients);
            $batches = array_chunk($validRecipients, $batchSize);

            $this->logAttempt('sendBulk', [
                'total_recipients' => $totalRecipients,
                'valid_recipients' => $validCount,
                'invalid_recipients' => count($invalidRecipients),
                'batches' => count($batches),
                'batch_size' => $batchSize,
                'message_length' => strlen($message)
            ]);

            $results = [];
            $startTime = microtime(true);

            // Traitement par lots
            foreach ($batches as $batchIndex => $batch) {
                $batchNumber = $batchIndex + 1;
                $this->logInfo("Traitement du lot {$batchNumber}/" . count($batches) . " (" . count($batch) . " SMS)");

                $batchStartTime = microtime(true);

                // Envoi de chaque SMS du lot
                foreach ($batch as $phone) {
                    $result = $this->send($phone, $message, $options);
                    $results[] = $result;
                }

                $batchDuration = microtime(true) - $batchStartTime;
                $this->logInfo("Lot {$batchNumber} terminé en " . round($batchDuration, 2) . "s");

                // Pause entre les lots (sauf pour le dernier)
                if ($batchIndex < count($batches) - 1 && $delay > 0) {
                    $this->logInfo("Pause de {$delay}s avant le prochain lot");
                    sleep($delay);
                }
            }

            // Ajout des résultats pour les numéros invalides
            foreach ($invalidRecipients as $invalidPhone) {
                $results[] = [
                    'success' => false,
                    'error' => 'Numéro de téléphone invalide',
                    'phone' => $invalidPhone,
                    'data' => null,
                    'provider' => $this->providerName
                ];
            }

            // Calcul des statistiques
            $successful = array_filter($results, fn($r) => $r['success']);
            $failed = array_filter($results, fn($r) => !$r['success']);
            $totalDuration = microtime(true) - $startTime;

            $summary = [
                'success' => true,
                'data' => [
                    'total_recipients' => $totalRecipients,
                    'valid_recipients' => $validCount,
                    'invalid_recipients' => count($invalidRecipients),
                    'successful_sends' => count($successful),
                    'failed_sends' => count($failed),
                    'success_rate' => $validCount > 0 ? round((count($successful) / $validCount) * 100, 2) : 0,
                    'duration_seconds' => round($totalDuration, 2),
                    'throughput_per_minute' => $totalDuration > 0 ? round(($validCount / $totalDuration) * 60, 2) : 0,
                    'results' => $results
                ],
                'error' => null,
                'provider' => $this->providerName
            ];

            $this->logResult('sendBulk', $summary, [
                'duration' => $totalDuration,
                'throughput' => $summary['data']['throughput_per_minute']
            ]);

            return $summary;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => $this->providerName
            ];

            $this->logError('sendBulk', $e, [
                'recipients_count' => count($recipients ?? []),
                'message_length' => isset($message) ? strlen($message) : null,
                'options' => $options
            ]);

            return $error;
        }
    }

    /**
     * Vérifier le statut d'un message
     */
    public function checkStatus(string $messageId): array
    {
        try {
            if (empty($messageId)) {
                throw new Exception('Message ID requis');
            }

            $this->logAttempt('checkStatus', ['message_id' => $messageId]);

            // Construction de la requête de statut
            $requestData = $this->buildStatusRequest($messageId);

            // Envoi de la requête
            $response = $this->sendRequest($requestData);

            // Analyse de la réponse
            $result = $this->parseStatusResponse($response);
            $result['provider'] = $this->providerName;
            $result['message_id'] = $messageId;

            $this->logResult('checkStatus', $result, ['message_id' => $messageId]);

            return $result;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => $this->providerName,
                'message_id' => $messageId
            ];

            $this->logError('checkStatus', $e, ['message_id' => $messageId]);

            return $error;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de validation
    |--------------------------------------------------------------------------
    */

    /**
     * Validation du numéro de téléphone
     */
    public function validatePhone(string $phone): bool
    {
        // Suppression des espaces et caractères spéciaux
        $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);

        // Vérifications de base
        if (empty($cleanPhone)) {
            return false;
        }

        // Longueur minimale/maximale
        $length = strlen($cleanPhone);
        if ($length < 8 || $length > 15) {
            return false;
        }

        // Format international recommandé
        if (str_starts_with($cleanPhone, '+')) {
            return preg_match('/^\+[1-9]\d{6,14}$/', $cleanPhone) === 1;
        }

        // Format local (à adapter selon le pays)
        return preg_match('/^[0-9]{8,14}$/', $cleanPhone) === 1;
    }

    /**
     * Validation du message
     */
    protected function validateMessage(string $message): void
    {
        if (empty(trim($message))) {
            throw new Exception('Message vide');
        }

        $maxLength = $this->getMaxMessageLength();
        if (strlen($message) > $maxLength) {
            throw new Exception("Message trop long (max {$maxLength} caractères)");
        }

        // Validation des caractères (éviter les caractères non supportés)
        if (!mb_check_encoding($message, 'UTF-8')) {
            throw new Exception('Message contient des caractères non valides');
        }
    }

    /**
     * Validation de la configuration du provider
     */
    protected function validateConfig(): void
    {
        $required = $this->getRequiredConfigKeys();

        foreach ($required as $key) {
            if (!isset($this->config[$key]) || empty($this->config[$key])) {
                throw new Exception("Configuration manquante pour {$this->providerName}: {$key}");
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes utilitaires
    |--------------------------------------------------------------------------
    */

    /**
     * Formatage du numéro de téléphone
     */
    protected function formatPhone(string $phone): string
    {
        // Suppression des espaces et caractères spéciaux
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // Logique de formatage spécifique (à adapter selon le pays)
        if (!str_starts_with($phone, '+') && !str_starts_with($phone, '00')) {
            // Exemple pour le Congo (+242)
            if (strlen($phone) === 9 && str_starts_with($phone, '0')) {
                $phone = '+242' . substr($phone, 1);
            } elseif (strlen($phone) === 8) {
                $phone = '+242' . $phone;
            }
        }

        return $phone;
    }

    /**
     * Masquer le numéro de téléphone pour les logs (RGPD)
     */
    protected function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }

        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }

    /**
     * Obtenir les informations du provider
     */
    public function getProviderInfo(): array
    {
        return [
            'name' => $this->providerName,
            'type' => 'sms',
            'config_keys' => array_keys($this->config),
            'supports' => $this->getSupportedFeatures(),
            'limits' => $this->getLimits(),
            'default_options' => $this->defaultOptions
        ];
    }

    /**
     * Test de connexion générique
     */
    public function testConnection(): array
    {
        try {
            $startTime = microtime(true);

            // Test basique - tentative de récupération du solde
            $balance = $this->getBalance();

            $responseTime = microtime(true) - $startTime;

            if ($balance['success']) {
                return [
                    'success' => true,
                    'data' => [
                        'provider' => $this->providerName,
                        'status' => 'connected',
                        'response_time_ms' => round($responseTime * 1000, 2),
                        'balance' => $balance['data'],
                        'config_valid' => true
                    ],
                    'error' => null
                ];
            } else {
                throw new Exception($balance['error']);
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Échec de connexion à {$this->providerName}: " . $e->getMessage(),
                'data' => [
                    'provider' => $this->providerName,
                    'status' => 'disconnected',
                    'config_valid' => false
                ],
                'provider' => $this->providerName
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de configuration (à surcharger si nécessaire)
    |--------------------------------------------------------------------------
    */

    /**
     * Clés de configuration requises
     */
    protected function getRequiredConfigKeys(): array
    {
        return ['api_url'];
    }

    /**
     * Fonctionnalités supportées par défaut
     */
    protected function getSupportedFeatures(): array
    {
        return ['sms', 'bulk', 'status_check', 'balance_check'];
    }

    /**
     * Limites par défaut
     */
    protected function getLimits(): array
    {
        return [
            'max_message_length' => 160,
            'max_bulk_recipients' => 1000,
            'rate_limit_per_minute' => 60,
            'batch_size' => 50,
            'batch_delay_seconds' => 1
        ];
    }

    /**
     * Longueur maximale du message
     */
    protected function getMaxMessageLength(): int
    {
        return $this->config['max_message_length'] ?? 160;
    }

    /**
     * Taille des lots pour envoi en masse
     */
    protected function getBatchSize(): int
    {
        return $this->config['batch_size'] ?? 50;
    }

    /**
     * Délai entre les lots
     */
    protected function getBatchDelay(): int
    {
        return $this->config['batch_delay'] ?? 1;
    }

    /*
    |--------------------------------------------------------------------------
    | Logging uniforme
    |--------------------------------------------------------------------------
    */

    /**
     * Log des tentatives
     */
    protected function logAttempt(string $action, array $data): void
    {
        Log::channel('communication')->info("SMS {$this->providerName} - {$action} attempt", [
            'provider' => $this->providerName,
            'action' => $action,
            'data' => $data,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log des résultats
     */
    protected function logResult(string $action, array $result, array $context = []): void
    {
        $level = $result['success'] ? 'info' : 'warning';

        Log::channel('communication')->{$level}("SMS {$this->providerName} - {$action} result", [
            'provider' => $this->providerName,
            'action' => $action,
            'success' => $result['success'],
            'error' => $result['error'] ?? null,
            'context' => $context,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log des erreurs
     */
    protected function logError(string $action, Exception $e, array $context = []): void
    {
        Log::channel('communication')->error("SMS {$this->providerName} - {$action} error", [
            'provider' => $this->providerName,
            'action' => $action,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'context' => $context,
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log d'informations générales
     */
    protected function logInfo(string $message, array $context = []): void
    {
        Log::channel('communication')->info("SMS {$this->providerName} - {$message}", [
            'provider' => $this->providerName,
            'context' => $context,
            'timestamp' => now()->toISOString()
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helper pour requêtes HTTP avec retry intelligent
    |--------------------------------------------------------------------------
    */

    /**
     * Exécuter une requête HTTP avec retry automatique
     */
    protected function makeHttpRequest(string $method, string $url, array $data = [], array $headers = []): array
    {
        $timeout = $this->config['timeout'] ?? 30;
        $maxRetries = $this->config['max_retries'] ?? 2;
        $retryDelay = $this->config['retry_delay'] ?? 1;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $this->logInfo("HTTP {$method} tentative {$attempt}/{$maxRetries}", [
                    'url' => $url,
                    'timeout' => $timeout
                ]);

                $response = Http::timeout($timeout)
                    ->withHeaders($headers)
                    ->{$method}($url, $data);

                if ($response->successful()) {
                    return [
                        'success' => true,
                        'data' => $response->json() ?? $response->body(),
                        'status_code' => $response->status(),
                        'headers' => $response->headers()
                    ];
                } else {
                    throw new Exception("HTTP {$response->status()}: {$response->body()}");
                }

            } catch (Exception $e) {
                $this->logInfo("Tentative {$attempt}/{$maxRetries} échouée", [
                    'error' => $e->getMessage(),
                    'url' => $url
                ]);

                if ($attempt === $maxRetries) {
                    throw new Exception("Échec après {$maxRetries} tentatives: " . $e->getMessage());
                }

                // Délai progressif avant retry
                $delay = $retryDelay * $attempt;
                $this->logInfo("Attente de {$delay}s avant retry");
                sleep($delay);
            }
        }
        // Ajout d'un return de secours pour satisfaire le linter
        return [
            'success' => false,
            'error' => 'Erreur inconnue dans makeHttpRequest',
            'data' => null,
            'status_code' => null,
            'headers' => []
        ];
    }
}
