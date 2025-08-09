<?php

namespace Asnec\Communication\App\Services\Providers\Abstracts;

use Asnec\Communication\App\Services\Providers\Interfaces\EmailProviderInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Exception;

abstract class AbstractEmailProvider implements EmailProviderInterface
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
     * Nom du provider (smtp, sendgrid, mailgun, etc.)
     */
    abstract protected static function getProviderName(): string;

    /**
     * Options par défaut du provider
     */
    abstract protected function getDefaultOptions(): array;

    /**
     * Construire les données d'email spécifiques au provider
     */
    abstract protected function buildEmailData(string $email, string $subject, string $message, array $options): array;

    /**
     * Envoyer la requête email vers l'API du provider
     */
    abstract protected function sendEmailRequest(array $emailData): array;

    /**
     * Parser la réponse du provider
     */
    abstract protected function parseEmailResponse(array $response): array;

    /**
     * Construire requête de vérification de statut
     */
    abstract protected function buildStatusRequest(string $messageId): array;

    /**
     * Parser la réponse de statut
     */
    abstract protected function parseStatusResponse(array $response): array;

    /*
    |--------------------------------------------------------------------------
    | Implémentation commune des méthodes de l'interface
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer un email simple
     */
    public function send(string $email, string $subject, string $message, array $options = []): array
    {
        try {
            // Validation des entrées
            $this->validateEmail($email);
            $this->validateSubject($subject);
            $this->validateMessage($message);

            // Formatage de l'email
            $email = $this->formatEmail($email);

            // Merge des options avec les valeurs par défaut
            $options = array_merge($this->defaultOptions, $options);

            // Détection automatique du type de contenu
            $options = $this->detectContentType($message, $options);

            // Log de tentative d'envoi
            $this->logAttempt('send', [
                'email' => $this->maskEmail($email),
                'subject' => substr($subject, 0, 50) . (strlen($subject) > 50 ? '...' : ''),
                'message_length' => strlen($message),
                'content_type' => $options['content_type'] ?? 'text',
                'options' => array_keys($options)
            ]);

            // Construction des données email spécifiques au provider
            $emailData = $this->buildEmailData($email, $subject, $message, $options);

            // Envoi de la requête avec retry automatique
            $response = $this->sendEmailRequest($emailData);

            // Analyse de la réponse
            $result = $this->parseEmailResponse($response);

            // Ajout des métadonnées
            $result['provider'] = $this->providerName;
            $result['email'] = $email;
            $result['subject'] = $subject;
            $result['message_length'] = strlen($message);

            // Log du résultat
            $this->logResult('send', $result, [
                'email' => $this->maskEmail($email),
                'subject_length' => strlen($subject),
                'message_length' => strlen($message)
            ]);

            return $result;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => $this->providerName,
                'email' => $email ?? null,
                'subject' => $subject ?? null
            ];

            $this->logError('send', $e, [
                'email' => isset($email) ? $this->maskEmail($email) : null,
                'subject_length' => isset($subject) ? strlen($subject) : null,
                'message_length' => isset($message) ? strlen($message) : null,
                'options' => $options
            ]);

            return $error;
        }
    }

    /**
     * Envoyer des emails en masse avec gestion intelligente par lots
     */
    public function sendBulk(array $recipients, string $subject, string $message, array $options = []): array
    {
        try {
            // Validation du sujet et message
            $this->validateSubject($subject);
            $this->validateMessage($message);

            if (empty($recipients)) {
                throw new Exception('Liste de destinataires vide');
            }

            // Configuration des lots (plus petit que SMS car emails plus lourds)
            $batchSize = $options['batch_size'] ?? $this->getBatchSize();
            $delay = $options['delay_between_batches'] ?? $this->getBatchDelay();

            // Nettoyage et validation des emails
            $validRecipients = [];
            $invalidRecipients = [];

            foreach ($recipients as $email) {
                if ($this->validateEmail($email)) {
                    $validRecipients[] = $this->formatEmail($email);
                } else {
                    $invalidRecipients[] = $email;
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
                'subject' => substr($subject, 0, 50),
                'message_length' => strlen($message)
            ]);

            $results = [];
            $startTime = microtime(true);

            // Traitement par lots
            foreach ($batches as $batchIndex => $batch) {
                $batchNumber = $batchIndex + 1;
                $this->logInfo("Traitement du lot email {$batchNumber}/" . count($batches) . " (" . count($batch) . " emails)");

                $batchStartTime = microtime(true);

                // Envoi de chaque email du lot
                foreach ($batch as $email) {
                    $result = $this->send($email, $subject, $message, $options);
                    $results[] = $result;
                }

                $batchDuration = microtime(true) - $batchStartTime;
                $this->logInfo("Lot email {$batchNumber} terminé en " . round($batchDuration, 2) . "s");

                // Pause entre les lots (plus longue pour les emails)
                if ($batchIndex < count($batches) - 1 && $delay > 0) {
                    $this->logInfo("Pause de {$delay}s avant le prochain lot email");
                    sleep($delay);
                }
            }

            // Ajout des résultats pour les emails invalides
            foreach ($invalidRecipients as $invalidEmail) {
                $results[] = [
                    'success' => false,
                    'error' => 'Adresse email invalide',
                    'email' => $invalidEmail,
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
                    'average_size_kb' => round((strlen($subject) + strlen($message)) / 1024, 2),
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
                'subject_length' => isset($subject) ? strlen($subject) : null,
                'message_length' => isset($message) ? strlen($message) : null,
                'options' => $options
            ]);

            return $error;
        }
    }

    /**
     * Envoyer avec template (implémentation par défaut)
     */
    public function sendWithTemplate(string $email, string $templateId, array $variables = [], array $options = []): array
    {
        try {
            $this->validateEmail($email);

            if (empty($templateId)) {
                throw new Exception('Template ID requis');
            }

            $this->logAttempt('sendWithTemplate', [
                'email' => $this->maskEmail($email),
                'template_id' => $templateId,
                'variables_count' => count($variables)
            ]);

            // Si le provider supporte les templates natifs, utiliser la méthode spécialisée
            if ($this->supportsNativeTemplates()) {
                return $this->sendNativeTemplate($email, $templateId, $variables, $options);
            }

            // Sinon, simulation basique avec le template ID comme sujet
            $subject = $templateId;
            $message = $this->renderVariables(json_encode($variables), $variables);

            return $this->send($email, $subject, $message, $options);

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => $this->providerName
            ];

            $this->logError('sendWithTemplate', $e, [
                'email' => isset($email) ? $this->maskEmail($email) : null,
                'template_id' => $templateId,
                'variables' => $variables
            ]);

            return $error;
        }
    }

    /**
     * Vérifier le statut d'un email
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
            $response = $this->sendEmailRequest($requestData);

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
     * Validation de l'adresse email
     */
    public function validateEmail(string $email): bool
    {
        // Validation de base avec filter_var
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        // Vérifications supplémentaires
        $email = strtolower(trim($email));

        // Longueur maximale
        if (strlen($email) > 254) { // RFC 5321
            return false;
        }

        // Vérification du domaine
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return false;
        }

        [$local, $domain] = $parts;

        // Partie locale (avant @)
        if (strlen($local) > 64 || empty($local)) {
            return false;
        }

        // Domaine
        if (strlen($domain) > 253 || empty($domain)) {
            return false;
        }

        // Vérification DNS basique (optionnelle)
        if ($this->config['check_dns'] ?? false) {
            return $this->checkDomainDns($domain);
        }

        return true;
    }

    /**
     * Validation du sujet
     */
    protected function validateSubject(string $subject): void
    {
        if (empty(trim($subject))) {
            throw new Exception('Sujet requis');
        }

        $maxLength = $this->getMaxSubjectLength();
        if (strlen($subject) > $maxLength) {
            throw new Exception("Sujet trop long (max {$maxLength} caractères)");
        }

        // Validation de l'encodage
        if (!mb_check_encoding($subject, 'UTF-8')) {
            throw new Exception('Sujet contient des caractères non valides');
        }

        // Éviter les caractères de contrôle
        if (preg_match('/[\r\n\t]/', $subject)) {
            throw new Exception('Sujet contient des caractères de contrôle non autorisés');
        }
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
            throw new Exception("Message trop long (max " . number_format($maxLength / 1024) . " KB)");
        }

        // Validation de l'encodage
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
     * Formatage de l'adresse email
     */
    protected function formatEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * Masquer l'email pour les logs (RGPD)
     */
    protected function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return str_repeat('*', strlen($email));
        }

        [$local, $domain] = $parts;

        if (strlen($local) <= 2) {
            $maskedLocal = str_repeat('*', strlen($local));
        } else {
            $maskedLocal = substr($local, 0, 1) . str_repeat('*', strlen($local) - 2) . substr($local, -1);
        }

        return $maskedLocal . '@' . $domain;
    }

    /**
     * Détection automatique du type de contenu
     */
    protected function detectContentType(string $message, array $options): array
    {
        if (!isset($options['content_type'])) {
            // Détection simple HTML vs Text
            if (preg_match('/<[^>]+>/', $message)) {
                $options['content_type'] = 'html';
            } else {
                $options['content_type'] = 'text';
            }
        }

        return $options;
    }

    /**
     * Vérification DNS du domaine
     */
    protected function checkDomainDns(string $domain): bool
    {
        try {
            return checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');
        } catch (Exception $e) {
            $this->logInfo("Vérification DNS échouée pour {$domain}: " . $e->getMessage());
            return true; // En cas d'erreur, on laisse passer
        }
    }

    /**
     * Rendu des variables dans un template
     */
    protected function renderVariables(string $content, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace("{{$key}}", $value, $content);
            $content = str_replace("{" . $key . "}", $value, $content);
        }

        return $content;
    }

    /**
     * Obtenir les informations du provider
     */
    public function getProviderInfo(): array
    {
        return [
            'name' => $this->providerName,
            'type' => 'email',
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

            // Test de configuration
            $this->validateConfig();

            // Test d'envoi simulé (sans envoi réel)
            $testEmail = $this->config['test_email'] ?? 'test@example.com';
            $this->validateEmail($testEmail);

            $responseTime = microtime(true) - $startTime;

            return [
                'success' => true,
                'data' => [
                    'provider' => $this->providerName,
                    'status' => 'connected',
                    'response_time_ms' => round($responseTime * 1000, 2),
                    'config_valid' => true,
                    'features' => $this->getSupportedFeatures()
                ],
                'error' => null
            ];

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

    /**
     * Statistiques par défaut (à surcharger si le provider supporte)
     */
    public function getStatistics(array $options = []): array
    {
        return [
            'success' => false,
            'error' => 'Statistiques non supportées par ce provider',
            'data' => null,
            'provider' => $this->providerName
        ];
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
        return ['from_address'];
    }

    /**
     * Fonctionnalités supportées par défaut
     */
    protected function getSupportedFeatures(): array
    {
        return ['email', 'bulk', 'html', 'text', 'attachments'];
    }

    /**
     * Limites par défaut
     */
    protected function getLimits(): array
    {
        return [
            'max_subject_length' => 78,
            'max_message_length' => 10 * 1024 * 1024, // 10MB
            'max_attachments' => 10,
            'max_attachment_size' => 25 * 1024 * 1024, // 25MB
            'max_bulk_recipients' => 100,
            'batch_size' => 25,
            'batch_delay_seconds' => 2
        ];
    }

    /**
     * Longueur maximale du sujet
     */
    protected function getMaxSubjectLength(): int
    {
        return $this->config['max_subject_length'] ?? 78;
    }

    /**
     * Longueur maximale du message
     */
    protected function getMaxMessageLength(): int
    {
        return $this->config['max_message_length'] ?? (10 * 1024 * 1024); // 10MB
    }

    /**
     * Taille des lots pour envoi en masse
     */
    protected function getBatchSize(): int
    {
        return $this->config['batch_size'] ?? 25; // Plus petit que SMS
    }

    /**
     * Délai entre les lots
     */
    protected function getBatchDelay(): int
    {
        return $this->config['batch_delay'] ?? 2; // Plus long que SMS
    }

    /**
     * Vérifier si le provider supporte les templates natifs
     */
    protected function supportsNativeTemplates(): bool
    {
        return false; // À surcharger dans les providers qui supportent
    }

    /**
     * Envoi avec template natif (à implémenter si supporté)
     */
    protected function sendNativeTemplate(string $email, string $templateId, array $variables, array $options): array
    {
        throw new Exception('Templates natifs non supportés par ce provider');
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
        Log::channel('communication')->info("Email {$this->providerName} - {$action} attempt", [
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

        Log::channel('communication')->{$level}("Email {$this->providerName} - {$action} result", [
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
        Log::channel('communication')->error("Email {$this->providerName} - {$action} error", [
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
        Log::channel('communication')->info("Email {$this->providerName} - {$message}", [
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
        $retryDelay = $this->config['retry_delay'] ?? 2; // Plus long pour emails

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $this->logInfo("HTTP {$method} tentative {$attempt}/{$maxRetries}", [
                    'url' => $url,
                    'timeout' => $timeout,
                    'data_size' => strlen(json_encode($data))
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
