<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Services\Providers\Interfaces\EmailProviderInterface;
use Illuminate\Support\Facades\Log;
use Exception;

class EmailManager
{
    protected array $providers = [];
    protected array $config;
    protected ?EmailProviderInterface $defaultProvider = null;
    protected ?EmailProviderInterface $activeProvider = null;

    public function __construct()
    {
        $this->config = config('communication.email_providers', []);
        $this->initializeProviders();
        $this->setDefaultProvider();
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes principales d'envoi
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer un email simple
     */
    public function send(string $email, string $subject, string $message, array $options = []): array
    {
        try {
            $provider = $this->getProvider($options['provider'] ?? null);

            $this->logAttempt('send', [
                'provider' => $provider->getProviderInfo()['name'],
                'email' => $this->maskEmail($email),
                'subject' => substr($subject, 0, 50),
                'message_length' => strlen($message),
                'content_type' => $options['content_type'] ?? 'auto-detect',
                'has_attachments' => !empty($options['attachments'])
            ]);

            // Validation avant envoi
            $this->validateSendRequest($email, $subject, $message, $options);

            // Vérification des limites de débit
            $this->checkRateLimit('email', $email);

            // Détection automatique du type de contenu si non spécifié
            $options = $this->detectContentType($message, $options);

            // Envoi via le provider
            $result = $provider->send($email, $subject, $message, $options);

            // Log et retour du résultat enrichi
            $enrichedResult = $this->enrichResult($result, [
                'manager' => 'EmailManager',
                'email' => $email,
                'subject' => $subject,
                'message_length' => strlen($message),
                'content_type' => $options['content_type']
            ]);

            $this->logResult('send', $enrichedResult);

            return $enrichedResult;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager',
                'provider' => $this->activeProvider?->getProviderInfo()['name'] ?? 'unknown'
            ];

            $this->logError('send', $e, [
                'email' => isset($email) ? $this->maskEmail($email) : null,
                'subject' => isset($subject) ? substr($subject, 0, 50) : null,
                'message_length' => isset($message) ? strlen($message) : null
            ]);

            return $error;
        }
    }

    /**
     * Envoyer des emails en masse
     */
    public function sendBulk(array $recipients, string $subject, string $message, array $options = []): array
    {
        try {
            $provider = $this->getProvider($options['provider'] ?? null);

            $this->logAttempt('sendBulk', [
                'provider' => $provider->getProviderInfo()['name'],
                'recipients_count' => count($recipients),
                'subject' => substr($subject, 0, 50),
                'message_length' => strlen($message),
                'content_type' => $options['content_type'] ?? 'auto-detect',
                'batch_size' => $options['batch_size'] ?? 'default'
            ]);

            // Validation en masse
            $this->validateBulkRequest($recipients, $subject, $message, $options);

            // Vérification quotas en masse
            $this->checkBulkLimits($recipients);

            // Détection automatique du type de contenu
            $options = $this->detectContentType($message, $options);

            // Envoi en masse via le provider
            $result = $provider->sendBulk($recipients, $subject, $message, $options);

            // Enrichissement du résultat
            $enrichedResult = $this->enrichBulkResult($result, [
                'manager' => 'EmailManager',
                'original_recipients_count' => count($recipients),
                'subject' => $subject,
                'message_length' => strlen($message),
                'content_type' => $options['content_type']
            ]);

            $this->logResult('sendBulk', $enrichedResult);

            return $enrichedResult;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager',
                'provider' => $this->activeProvider?->getProviderInfo()['name'] ?? 'unknown'
            ];

            $this->logError('sendBulk', $e, [
                'recipients_count' => count($recipients ?? []),
                'subject' => isset($subject) ? substr($subject, 0, 50) : null,
                'message_length' => isset($message) ? strlen($message) : null
            ]);

            return $error;
        }
    }

    /**
     * Envoyer un email depuis un template
     */
    public function sendFromTemplate(string $email, string $templateCode, array $variables = [], array $options = []): array
    {
        try {
            // Récupérer le service de template
            $templateService = app(TemplateService::class);

            // Rendre le template
            $message = $templateService->render($templateCode, $variables);

            // Générer un sujet si non fourni
            if (empty($options['subject'])) {
                $options['subject'] = $this->generateSubjectFromTemplate($templateCode, $variables);
            }

            // Ajouter les métadonnées du template
            $options['template_code'] = $templateCode;
            $options['template_variables'] = $variables;

            return $this->send($email, $options['subject'], $message, $options);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Erreur template Email: " . $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager',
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

            if (empty($options['subject'])) {
                $options['subject'] = $this->generateSubjectFromTemplate($templateCode, $variables);
            }

            $options['template_code'] = $templateCode;
            $options['template_variables'] = $variables;

            return $this->sendBulk($recipients, $options['subject'], $message, $options);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Erreur template Email en masse: " . $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager',
                'template_code' => $templateCode ?? null
            ];
        }
    }

    /**
     * Envoyer un email avec pièces jointes
     */
    public function sendWithAttachments(string $email, string $subject, string $message, array $attachments, array $options = []): array
    {
        try {
            // Validation des pièces jointes
            $this->validateAttachments($attachments);

            // Ajouter les pièces jointes aux options
            $options['attachments'] = $attachments;

            return $this->send($email, $subject, $message, $options);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Erreur pièces jointes: " . $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager'
            ];
        }
    }

    /**
     * Envoyer un email avec template natif du provider (si supporté)
     */
    public function sendWithProviderTemplate(string $email, string $templateId, array $variables = [], array $options = []): array
    {
        try {
            $provider = $this->getProvider($options['provider'] ?? null);

            // Vérifier si le provider supporte les templates natifs
            $providerInfo = $provider->getProviderInfo();
            if (!in_array('templates', $providerInfo['supports'] ?? [])) {
                throw new Exception("Le provider ne supporte pas les templates natifs");
            }

            $result = $provider->sendWithTemplate($email, $templateId, $variables, $options);

            return $this->enrichResult($result, [
                'manager' => 'EmailManager',
                'template_type' => 'provider_native',
                'template_id' => $templateId
            ]);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager'
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de statut et information
    |--------------------------------------------------------------------------
    */

    /**
     * Vérifier le statut d'un email
     */
    public function checkStatus(string $messageId, string $providerName = null): array
    {
        try {
            $provider = $this->getProvider($providerName);
            $result = $provider->checkStatus($messageId);

            return $this->enrichResult($result, [
                'manager' => 'EmailManager',
                'message_id' => $messageId
            ]);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager',
                'message_id' => $messageId
            ];
        }
    }

    /**
     * Tester la connexion d'un provider
     */
    public function testConnection(string $providerName = null): array
    {
        try {
            $provider = $this->getProvider($providerName);
            $result = $provider->testConnection();

            return $this->enrichResult($result, [
                'manager' => 'EmailManager',
                'tested_at' => now()->toISOString()
            ]);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'EmailManager'
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion des providers
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir un provider spécifique ou le provider par défaut
     */
    public function getProvider(string $providerName = null): EmailProviderInterface
    {
        if ($providerName) {
            if (!isset($this->providers[$providerName])) {
                throw new Exception("Provider Email '{$providerName}' non trouvé");
            }
            $this->activeProvider = $this->providers[$providerName];
        } else {
            if (!$this->defaultProvider) {
                throw new Exception("Aucun provider Email par défaut configuré");
            }
            $this->activeProvider = $this->defaultProvider;
        }

        return $this->activeProvider;
    }

    /**
     * Lister tous les providers disponibles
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
            'manager' => 'EmailManager',
            'total_providers' => count($providers)
        ];
    }

    /**
     * Changer le provider par défaut
     */
    public function setDefaultProvider(string $providerName = null): bool
    {
        if ($providerName) {
            if (!isset($this->providers[$providerName])) {
                throw new Exception("Provider '{$providerName}' non trouvé");
            }
            $this->defaultProvider = $this->providers[$providerName];
        } else {
            // Prendre le premier provider configuré et activé
            $defaultProviderName = config('communication.channels.email.default_provider', 'brevo');

            foreach ($this->providers as $name => $provider) {
                if ($name === $defaultProviderName) {
                    $this->defaultProvider = $provider;
                    break;
                }
            }

            // Si aucun provider par défaut trouvé, prendre le premier disponible
            if (!$this->defaultProvider && !empty($this->providers)) {
                $this->defaultProvider = array_values($this->providers)[0];
            }
        }

        Log::debug("Email Provider par défaut défini", [
            'provider' => $this->defaultProvider?->getProviderInfo()['name'] ?? 'aucun',
            'manager' => 'EmailManager'
        ]);

        return $this->defaultProvider !== null;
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
        Log::debug("EmailManager - Début initialisation providers");

        $emailProviders = config('communication.email_providers', []);

        foreach ($emailProviders as $providerKey => $providerConfig) {
            if (!($providerConfig['enabled'] ?? false)) {
                continue;
            }

            try {
                $providerClass = $providerConfig['class'] ?? null;

                if (!$providerClass || !class_exists($providerClass)) {
                    Log::warning("Classe provider email introuvable", [
                        'provider' => $providerKey,
                        'class' => $providerClass
                    ]);
                    continue;
                }

                $config = $providerConfig['config'] ?? [];

                // Pour Brevo, vérifier les variables d'environnement si la config est incomplète
                if ($providerKey === 'brevo') {
                    // Vérifier si les credentials sont présents dans la config
                    if (empty($config['api_key']) || empty($config['from_address'])) {
                        Log::debug("Configuration Brevo incomplète, vérification des variables d'environnement", [
                            'api_key' => !empty($config['api_key']) ? 'OK' : 'MANQUANT',
                            'from_address' => !empty($config['from_address']) ? 'OK' : 'MANQUANT'
                        ]);

                        // Utiliser les variables d'environnement directement si définies
                        if (env('BREVO_API_KEY') && env('BREVO_FROM_ADDRESS')) {
                            $config = array_merge($config, [
                                'api_key' => env('BREVO_API_KEY'),
                                'from_address' => env('BREVO_FROM_ADDRESS', 'noreply@asnec.cg'),
                                'from_name' => env('BREVO_FROM_NAME', 'ASNEC ERP'),
                                'reply_to' => env('BREVO_REPLY_TO'),
                                'timeout' => 30,
                                'track_opens' => true,
                                'track_clicks' => true,
                            ]);
                            Log::debug("Utilisation des variables d'environnement pour Brevo");
                        } else {
                            Log::warning("Variables d'environnement Brevo non définies", [
                                'BREVO_API_KEY' => env('BREVO_API_KEY') ? 'Défini' : 'Non défini',
                                'BREVO_FROM_ADDRESS' => env('BREVO_FROM_ADDRESS') ? 'Défini' : 'Non défini'
                            ]);
                        }
                    }
                }

                // Initialiser le provider
                $this->providers[$providerKey] = new $providerClass($config);

                Log::debug("Provider email initialisé", [
                    'provider' => $providerKey,
                    'class' => $providerClass,
                    'manager' => 'EmailManager'
                ]);

            } catch (Exception $e) {
                Log::error("Erreur initialisation provider email", [
                    'provider' => $providerKey,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'manager' => 'EmailManager'
                ]);
            }
        }

        // Fallback: Si Brevo n'a pas été initialisé, essayer avec les variables d'environnement directement
        if (!isset($this->providers['brevo']) && env('BREVO_API_KEY') && env('BREVO_FROM_ADDRESS')) {
            try {
                $brevoConfig = [
                    'api_key' => env('BREVO_API_KEY'),
                    'from_address' => env('BREVO_FROM_ADDRESS', 'noreply@asnec.cg'),
                    'from_name' => env('BREVO_FROM_NAME', 'ASNEC ERP'),
                    'reply_to' => env('BREVO_REPLY_TO'),
                    'timeout' => 30,
                    'track_opens' => true,
                    'track_clicks' => true,
                ];

                $brevoClass = \Asnec\Communication\App\Services\Providers\Email\BrevoProvider::class;
                if (class_exists($brevoClass)) {
                    $this->providers['brevo'] = new $brevoClass($brevoConfig);
                    Log::debug("Provider Brevo initialisé via variables d'environnement (fallback)");
                }
            } catch (Exception $e) {
                Log::error("Erreur initialisation Brevo via variables d'environnement", [
                    'error' => $e->getMessage(),
                    'manager' => 'EmailManager'
                ]);
            }
        }

        Log::debug("EmailManager initialisé", [
            'providers_count' => count($this->providers),
            'providers' => array_keys($this->providers)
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
    private function validateSendRequest(string $email, string $subject, string $message, array $options): void
    {
        if (empty(trim($email))) {
            throw new Exception('Adresse email requise');
        }

        if (empty(trim($subject))) {
            throw new Exception('Sujet requis');
        }

        if (empty(trim($message))) {
            throw new Exception('Message requis');
        }

        // Validation de l'email via le provider actif
        if (!$this->activeProvider->validateEmail($email)) {
            throw new Exception('Adresse email invalide');
        }

        // Vérification de la longueur du sujet
        $maxSubjectLength = $this->activeProvider->getProviderInfo()['limits']['max_subject_length'] ?? 998;
        if (strlen($subject) > $maxSubjectLength) {
            throw new Exception("Sujet trop long (max {$maxSubjectLength} caractères)");
        }

        // Vérification de la longueur du message
        $maxMessageLength = $this->activeProvider->getProviderInfo()['limits']['max_message_length'] ?? 10485760; // 10MB
        if (strlen($message) > $maxMessageLength) {
            $maxMB = round($maxMessageLength / 1048576, 1);
            throw new Exception("Message trop long (max {$maxMB} MB)");
        }
    }

    /**
     * Valider une demande d'envoi en masse
     */
    private function validateBulkRequest(array $recipients, string $subject, string $message, array $options): void
    {
        if (empty($recipients)) {
            throw new Exception('Liste de destinataires vide');
        }

        if (empty(trim($subject))) {
            throw new Exception('Sujet requis');
        }

        if (empty(trim($message))) {
            throw new Exception('Message requis');
        }

        // Vérifier les limites de destinataires
        $maxRecipients = $this->activeProvider->getProviderInfo()['limits']['max_bulk_recipients'] ?? 100;
        if (count($recipients) > $maxRecipients) {
            throw new Exception("Trop de destinataires (max {$maxRecipients})");
        }

        // Validation rapide des emails (les détails seront validés par le provider)
        $invalidEmails = array_filter($recipients, function($email) {
            return !filter_var($email, FILTER_VALIDATE_EMAIL);
        });

        if (!empty($invalidEmails)) {
            $count = count($invalidEmails);
            throw new Exception("Emails invalides détectés ({$count} sur " . count($recipients) . ")");
        }
    }

    /**
     * Valider les pièces jointes
     */
    private function validateAttachments(array $attachments): void
    {
        $maxAttachments = $this->activeProvider->getProviderInfo()['limits']['max_attachments'] ?? 10;
        $maxSize = $this->activeProvider->getProviderInfo()['limits']['max_attachment_size'] ?? 25 * 1024 * 1024; // 25MB

        if (count($attachments) > $maxAttachments) {
            throw new Exception("Trop de pièces jointes (max {$maxAttachments})");
        }

        foreach ($attachments as $attachment) {
            $path = is_array($attachment) ? $attachment['path'] : $attachment;

            if (!file_exists($path)) {
                throw new Exception("Fichier introuvable: " . basename($path));
            }

            $size = filesize($path);
            if ($size > $maxSize) {
                $maxMB = round($maxSize / 1048576, 1);
                throw new Exception("Fichier trop volumineux: " . basename($path) . " (max {$maxMB} MB)");
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de limitation de débit
    |--------------------------------------------------------------------------
    */

    /**
     * Vérifier les limites de débit
     */
    private function checkRateLimit(string $channel, string $recipient): void
    {
        $rateLimitConfig = config('communication.rate_limiting', []);

        if (!($rateLimitConfig['enabled'] ?? true)) {
            return;
        }

        // Implémentation basique - à améliorer avec Redis/Cache
        Log::debug("Rate limit vérifié", [
            'channel' => $channel,
            'recipient' => $this->maskEmail($recipient),
            'manager' => 'EmailManager'
        ]);
    }

    /**
     * Vérifier les limites en masse
     */
    private function checkBulkLimits(array $recipients): void
    {
        $bulkLimits = config('communication.rate_limiting.global_limits', []);
        $dailyLimit = $bulkLimits['per_day'] ?? 50000;

        if (count($recipients) > $dailyLimit) {
            throw new Exception("Limite quotidienne dépassée pour l'envoi en masse");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes utilitaires
    |--------------------------------------------------------------------------
    */

    /**
     * Détection automatique du type de contenu
     */
    private function detectContentType(string $message, array $options): array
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
     * Générer un sujet à partir du code template
     */
    private function generateSubjectFromTemplate(string $templateCode, array $variables): string
    {
        // Mapping des templates vers des sujets
        $subjectMap = [
            'rdv_confirmation' => 'Confirmation de votre rendez-vous',
            'rdv_rappel_24h' => 'Rappel: Rendez-vous demain',
            'rdv_rappel_2h' => 'Rappel urgent: Rendez-vous dans 2h',
            'rdv_annulation' => 'Annulation de votre rendez-vous',
            'rdv_report' => 'Report de votre rendez-vous',
            'examen_resultat_pret' => 'Vos résultats d\'examen sont prêts',
            'examen_preparation' => 'Préparation pour votre examen',
            'examen_resultat_urgent' => 'Résultats d\'examen importants',
            'campagne_vaccination' => 'Campagne de vaccination',
            'campagne_depistage' => 'Campagne de dépistage gratuit',
            'facture_rappel' => 'Rappel de facture',
            'medication_rappel' => 'Rappel de prise de médicament',
        ];

        $subject = $subjectMap[$templateCode] ?? 'Notification de l\'hôpital';

        // Enrichir avec des variables si disponibles
        if (isset($variables['hopital'])) {
            $subject .= ' - ' . $variables['hopital'];
        }

        return $subject;
    }

    /**
     * Enrichir le résultat avec des métadonnées du manager
     */
    private function enrichResult(array $result, array $metadata): array
    {
        if (isset($result['data']) && is_array($result['data'])) {
            $result['data'] = array_merge($result['data'], $metadata);
        } else {
            $result = array_merge($result, $metadata);
        }

        return $result;
    }

    /**
     * Enrichir le résultat d'envoi en masse
     */
    private function enrichBulkResult(array $result, array $metadata): array
    {
        $result = $this->enrichResult($result, $metadata);

        // Ajouter des statistiques utiles
        if ($result['success'] && isset($result['data']['results'])) {
            $results = $result['data']['results'];
            $successful = array_filter($results, fn($r) => $r['success']);
            $failed = array_filter($results, fn($r) => !$r['success']);

            $result['data']['manager_stats'] = [
                'total_processed' => count($results),
                'successful_count' => count($successful),
                'failed_count' => count($failed),
                'success_percentage' => count($results) > 0 ? round((count($successful) / count($results)) * 100, 2) : 0,
                'average_message_size_kb' => round(strlen($metadata['message_length'] ?? 0) / 1024, 2)
            ];
        }

        return $result;
    }

    /**
     * Masquer l'email pour les logs (RGPD)
     */
    private function maskEmail(string $email): string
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
        Log::channel('communication')->info("EmailManager - {$action} attempt", [
            'manager' => 'EmailManager',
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

        Log::channel('communication')->{$level}("EmailManager - {$action} result", [
            'manager' => 'EmailManager',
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
        Log::channel('communication')->error("EmailManager - {$action} error", [
            'manager' => 'EmailManager',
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
     * Obtenir les statistiques globales Email
     */
    public function getStatistics(array $filters = []): array
    {
        try {
            $stats = [
                'manager' => 'EmailManager',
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
                'manager' => 'EmailManager'
            ];
        }
    }

    /**
     * Diagnostic complet de l'EmailManager
     */
    public function getDiagnostics(): array
    {
        $diagnostics = [
            'manager' => 'EmailManager',
            'status' => 'operational',
            'providers' => [],
            'config' => [
                'default_provider' => config('communication.channels.email.default_provider'),
                'queue_enabled' => config('communication.queue.enabled'),
                'rate_limiting_enabled' => config('communication.rate_limiting.enabled')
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

        return [
            'success' => true,
            'data' => $diagnostics,
            'error' => null
        ];
    }
}
