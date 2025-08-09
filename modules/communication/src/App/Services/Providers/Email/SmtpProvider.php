<?php

namespace Asnec\Communication\App\Services\Providers\Email;

use Asnec\Communication\App\Services\Providers\Abstracts\AbstractEmailProvider;
use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;
use Exception;

class SmtpProvider extends AbstractEmailProvider
{
    /*
    |--------------------------------------------------------------------------
    | Implémentation des méthodes abstraites requises
    |--------------------------------------------------------------------------
    */

    /**
     * Nom du provider
     */
    protected static function getProviderName(): string
    {
        return 'smtp';
    }

    /**
     * Options par défaut pour SMTP
     */
    protected function getDefaultOptions(): array
    {
        return [
            'from' => $this->config['from_address'],
            'from_name' => $this->config['from_name'] ?? 'Hôpital Central',
            'content_type' => 'html',
            'priority' => 'normal',
            'charset' => 'UTF-8',
            'reply_to' => $this->config['reply_to'] ?? null
        ];
    }

    /**
     * Clés de configuration requises pour SMTP
     */
    protected function getRequiredConfigKeys(): array
    {
        return [
            'from_address',
            'host',
            'port',
            'username',
            'password'
        ];
    }

    /**
     * Construire les données d'email pour SMTP Laravel
     */
    protected function buildEmailData(string $email, string $subject, string $message, array $options): array
    {
        return [
            'to' => $email,
            'subject' => $subject,
            'message' => $message,
            'from' => $options['from'] ?? $this->defaultOptions['from'],
            'from_name' => $options['from_name'] ?? $this->defaultOptions['from_name'],
            'reply_to' => $options['reply_to'] ?? $this->defaultOptions['reply_to'],
            'content_type' => $options['content_type'] ?? $this->defaultOptions['content_type'],
            'attachments' => $options['attachments'] ?? [],
            'priority' => $options['priority'] ?? $this->defaultOptions['priority'],
            'headers' => $options['headers'] ?? []
        ];
    }

    /**
     * Envoyer l'email via Laravel Mail
     */
    protected function sendEmailRequest(array $emailData): array
    {
        try {
            $this->logInfo("Envoi email SMTP", [
                'to' => $this->maskEmail($emailData['to']),
                'subject' => substr($emailData['subject'], 0, 50),
                'content_type' => $emailData['content_type'],
                'has_attachments' => !empty($emailData['attachments']),
                'attachments_count' => count($emailData['attachments'])
            ]);

            // Configuration temporaire SMTP si différente de la config Laravel par défaut
            $this->configureSmtpConnection();

            $messageId = null;
            $success = false;
            $errorMessage = null;

            try {
                Mail::send([], [], function (Message $message) use ($emailData, &$messageId) {
                    // Configuration de base
                    $message->to($emailData['to'])
                        ->subject($emailData['subject'])
                        ->from($emailData['from'], $emailData['from_name']);

                    // Reply-to si spécifié
                    if (!empty($emailData['reply_to'])) {
                        $message->replyTo($emailData['reply_to']);
                    }

                    // Contenu selon le type
                    if ($emailData['content_type'] === 'html') {
                        $message->setBody($emailData['message'], 'text/html');

                        // Ajouter une version texte automatique si possible
                        $textVersion = $this->htmlToText($emailData['message']);
                        if ($textVersion !== $emailData['message']) {
                            $message->addPart($textVersion, 'text/plain');
                        }
                    } else {
                        $message->setBody($emailData['message'], 'text/plain');
                    }

                    // Priorité
                    $this->setPriority($message, $emailData['priority']);

                    // En-têtes personnalisés
                    foreach ($emailData['headers'] as $header => $value) {
                        $message->getSwiftMessage()->getHeaders()->addTextHeader($header, $value);
                    }

                    // Pièces jointes
                    foreach ($emailData['attachments'] as $attachment) {
                        $this->attachFile($message, $attachment);
                    }

                    // Récupérer l'ID du message Swift
                    $messageId = $message->getSwiftMessage()->getId();
                });

                $success = true;

            } catch (Exception $mailException) {
                $success = false;
                $errorMessage = $mailException->getMessage();

                $this->logError("Erreur envoi SMTP", $mailException, [
                    'to' => $this->maskEmail($emailData['to']),
                    'subject' => $emailData['subject']
                ]);
            }

            return [
                'success' => $success,
                'data' => $success ? [
                    'message_id' => $messageId ?? 'smtp_' . uniqid(),
                    'status' => 'sent',
                    'to' => $emailData['to'],
                    'subject' => $emailData['subject'],
                    'sent_at' => now()->toISOString()
                ] : null,
                'error' => $success ? null : $errorMessage,
                'status_code' => $success ? 200 : 500,
                'headers' => []
            ];

        } catch (Exception $e) {
            throw new Exception("Erreur SMTP: " . $e->getMessage());
        }
    }

    /**
     * Parser la réponse SMTP
     */
    protected function parseEmailResponse(array $response): array
    {
        if ($response['success']) {
            return [
                'success' => true,
                'data' => [
                    'message_id' => $response['data']['message_id'],
                    'status' => 'sent',
                    'sent_at' => $response['data']['sent_at'],
                    'provider_response' => $response['data']
                ],
                'error' => null,
                'raw_response' => json_encode($response)
            ];
        } else {
            return [
                'success' => false,
                'data' => null,
                'error' => $response['error'] ?? 'Erreur SMTP inconnue',
                'raw_response' => json_encode($response)
            ];
        }
    }

    /**
     * Construire requête de vérification de statut
     */
    protected function buildStatusRequest(string $messageId): array
    {
        // SMTP ne supporte pas le tracking natif des emails
        return [
            'message_id' => $messageId,
            'provider' => 'smtp',
            'tracking_available' => false
        ];
    }

    /**
     * Parser la réponse de statut
     */
    protected function parseStatusResponse(array $response): array
    {
        // SMTP basique ne fournit pas de statut de livraison après envoi
        return [
            'success' => true,
            'data' => [
                'message_id' => $response['message_id'],
                'status' => 'sent',
                'status_description' => 'Email envoyé via SMTP (tracking non disponible)',
                'tracking_available' => false,
                'last_updated' => now()->toISOString(),
                'note' => 'Le statut "sent" indique que l\'email a été transmis au serveur SMTP. Pour un tracking avancé, utilisez SendGrid ou Mailgun.'
            ],
            'error' => null
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes spécifiques SMTP
    |--------------------------------------------------------------------------
    */

    /**
     * Configurer la connexion SMTP temporaire
     */
    private function configureSmtpConnection(): void
    {
        // Ne reconfigurer que si les paramètres SMTP sont fournis
        if (isset($this->config['host'])) {
            config([
                'mail.mailers.smtp.host' => $this->config['host'],
                'mail.mailers.smtp.port' => $this->config['port'],
                'mail.mailers.smtp.username' => $this->config['username'],
                'mail.mailers.smtp.password' => $this->config['password'],
                'mail.mailers.smtp.encryption' => $this->config['encryption'] ?? 'tls',
                'mail.mailers.smtp.timeout' => $this->config['timeout'] ?? 60,
                'mail.from.address' => $this->config['from_address'],
                'mail.from.name' => $this->config['from_name'] ?? 'Hôpital Central'
            ]);
        }
    }

    /**
     * Définir la priorité du message
     */
    private function setPriority(Message $message, string $priority): void
    {
        $priorityMap = [
            'low' => 5,
            'normal' => 3,
            'high' => 2,
            'urgent' => 1
        ];

        $priorityValue = $priorityMap[$priority] ?? 3;
        $message->getSwiftMessage()->setPriority($priorityValue);

        // Ajouter des en-têtes de priorité supplémentaires
        $headers = $message->getSwiftMessage()->getHeaders();

        if ($priority === 'urgent') {
            $headers->addTextHeader('X-Priority', '1');
            $headers->addTextHeader('X-MSMail-Priority', 'High');
            $headers->addTextHeader('Importance', 'High');
        } elseif ($priority === 'high') {
            $headers->addTextHeader('X-Priority', '2');
            $headers->addTextHeader('X-MSMail-Priority', 'High');
            $headers->addTextHeader('Importance', 'High');
        } elseif ($priority === 'low') {
            $headers->addTextHeader('X-Priority', '5');
            $headers->addTextHeader('X-MSMail-Priority', 'Low');
            $headers->addTextHeader('Importance', 'Low');
        }
    }

    /**
     * Gérer les pièces jointes
     */
    private function attachFile(Message $message, $attachment): void
    {
        try {
            if (is_array($attachment)) {
                // Pièce jointe avec métadonnées
                $path = $attachment['path'];
                $name = $attachment['name'] ?? basename($path);
                $mime = $attachment['mime'] ?? null;

                if (!file_exists($path)) {
                    throw new Exception("Fichier joint introuvable: {$path}");
                }

                // Utiliser attachFromPath pour Laravel 9+/Symfony Mailer
                $message->attachFromPath($path, $name, $mime ? ['mime' => $mime] : []);

                $this->logInfo("Pièce jointe ajoutée", [
                    'file' => $name,
                    'size' => filesize($path),
                    'mime' => $mime
                ]);

            } elseif (is_string($attachment)) {
                // Chemin simple vers le fichier
                if (!file_exists($attachment)) {
                    throw new Exception("Fichier joint introuvable: {$attachment}");
                }

                $message->attachFromPath($attachment);

                $this->logInfo("Pièce jointe ajoutée", [
                    'file' => basename($attachment),
                    'size' => filesize($attachment)
                ]);
            }

        } catch (Exception $e) {
            $this->logError("Erreur pièce jointe", $e, ['attachment' => $attachment]);
            throw new Exception("Erreur lors de l'ajout de la pièce jointe: " . $e->getMessage());
        }
    }

    /**
     * Conversion basique HTML vers texte
     */
    private function htmlToText(string $html): string
    {
        // Conversion basique pour version texte automatique
        $text = $html;

        // Remplacer les balises courantes
        $text = str_replace(['<br>', '<br/>', '<br />'], "\n", $text);
        $text = str_replace(['<p>', '</p>'], ["\n", "\n"], $text);
        $text = str_replace(['<li>', '</li>'], ["• ", "\n"], $text);

        // Supprimer toutes les balises HTML
        $text = strip_tags($text);

        // Nettoyer les espaces
        $text = preg_replace('/\n\s*\n/', "\n\n", $text);
        $text = trim($text);

        return $text;
    }

    /**
     * Test de connexion SMTP
     */
    public function testConnection(): array
    {
        try {
            $startTime = microtime(true);

            // Validation de la config
            $this->validateConfig();

            // Configuration SMTP
            $this->configureSmtpConnection();

            // Test d'envoi vers l'adresse de test
            $testEmail = $this->config['test_email'] ?? $this->config['from_address'];

            $result = $this->send(
                $testEmail,
                'Test de connexion SMTP - ' . now()->format('Y-m-d H:i:s'),
                'Ce message confirme que la configuration SMTP de l\'hôpital fonctionne correctement.<br><br>Serveur: ' . $this->config['host'] . '<br>Port: ' . $this->config['port'],
                ['content_type' => 'html']
            );

            $responseTime = microtime(true) - $startTime;

            if ($result['success']) {
                return [
                    'success' => true,
                    'data' => [
                        'provider' => $this->providerName,
                        'status' => 'connected',
                        'smtp_host' => $this->config['host'],
                        'smtp_port' => $this->config['port'],
                        'smtp_encryption' => $this->config['encryption'] ?? 'none',
                        'test_email_sent' => true,
                        'test_recipient' => $this->maskEmail($testEmail),
                        'message_id' => $result['data']['message_id'] ?? null,
                        'response_time_ms' => round($responseTime * 1000, 2)
                    ],
                    'error' => null
                ];
            } else {
                throw new Exception($result['error']);
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Test SMTP échoué: " . $e->getMessage(),
                'data' => [
                    'provider' => $this->providerName,
                    'status' => 'disconnected',
                    'smtp_host' => $this->config['host'] ?? 'non configuré',
                    'smtp_port' => $this->config['port'] ?? 'non configuré'
                ]
            ];
        }
    }

    /**
     * Fonctionnalités supportées par SMTP
     */
    protected function getSupportedFeatures(): array
    {
        return [
            'email',
            'bulk',
            'html',
            'text',
            'attachments',
            'priority',
            'custom_headers',
            'reply_to',
            'multipart' // HTML + text automatique
        ];
    }

    /**
     * Limites spécifiques SMTP
     */
    protected function getLimits(): array
    {
        return [
            'max_subject_length' => 998, // RFC 2822 compliance
            'max_message_length' => 50 * 1024 * 1024, // 50MB
            'max_attachments' => 20,
            'max_attachment_size' => 25 * 1024 * 1024, // 25MB
            'max_bulk_recipients' => 50, // Conservateur pour éviter le spam
            'batch_size' => 10, // Plus petit pour SMTP
            'batch_delay_seconds' => 5 // Plus lent pour éviter rate limiting
        ];
    }

    /**
     * Support des templates natifs
     */
    protected function supportsNativeTemplates(): bool
    {
        return false; // SMTP basique ne supporte pas les templates natifs
    }

    /**
     * Configuration recommandée pour l'hôpital au Congo
     */
    public static function getRecommendedConfig(): array
    {
        return [
            'host' => env('MAIL_HOST', 'localhost'),
            'port' => env('MAIL_PORT', 587),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'from_address' => env('MAIL_FROM_ADDRESS', 'noreply@hopital.cg'),
            'from_name' => env('MAIL_FROM_NAME', 'Hôpital Central de Brazzaville'),
            'reply_to' => env('MAIL_REPLY_TO', 'contact@hopital.cg'),
            'timeout' => 60,
            'max_retries' => 2,
            'retry_delay' => 5,
            'batch_size' => 10,
            'batch_delay' => 5,
            'test_email' => env('MAIL_TEST_ADDRESS'),
            'check_dns' => false // Désactivé pour éviter les problèmes réseau locaux
        ];
    }

    /**
     * Statistiques basiques pour SMTP
     */
    public function getStatistics(array $options = []): array
    {
        return [
            'success' => true,
            'data' => [
                'provider' => $this->providerName,
                'type' => 'smtp',
                'tracking_available' => false,
                'note' => 'SMTP ne fournit pas de statistiques détaillées après envoi',
                'recommendation' => 'Pour des statistiques avancées (ouverture, clics), utilisez SendGrid ou Mailgun',
                'sent_emails' => 'Consultez la table communication_logs pour l\'historique complet'
            ],
            'error' => null
        ];
    }

    /**
     * Validation spécifique SMTP
     */
    public function validateSmtpConfig(): array
    {
        $errors = [];

        if (empty($this->config['host'])) {
            $errors[] = 'Host SMTP requis';
        }

        if (empty($this->config['port']) || !is_numeric($this->config['port'])) {
            $errors[] = 'Port SMTP valide requis (587, 465, 25)';
        }

        if (empty($this->config['from_address']) || !filter_var($this->config['from_address'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email expéditeur valide requise';
        }

        if (in_array($this->config['encryption'] ?? '', ['tls', 'ssl']) && empty($this->config['username'])) {
            $errors[] = 'Nom d\'utilisateur requis pour SMTP authentifié';
        }

        if (!empty($this->config['reply_to']) && !filter_var($this->config['reply_to'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse reply-to invalide';
        }

        // Validation des ports communs
        $port = (int) ($this->config['port'] ?? 0);
        if (!in_array($port, [25, 465, 587, 2525])) {
            $errors[] = 'Port SMTP inhabituel. Ports recommandés: 587 (TLS), 465 (SSL), 25 (non-sécurisé)';
        }

        return $errors;
    }

    /**
     * Informations de debugging pour l'administrateur
     */
    public function getDebugInfo(): array
    {
        return [
            'provider' => $this->providerName,
            'config' => [
                'host' => $this->config['host'] ?? 'non configuré',
                'port' => $this->config['port'] ?? 'non configuré',
                'encryption' => $this->config['encryption'] ?? 'none',
                'username' => !empty($this->config['username']) ? 'configuré' : 'non configuré',
                'password' => !empty($this->config['password']) ? 'configuré' : 'non configuré',
                'from_address' => $this->config['from_address'] ?? 'non configuré'
            ],
            'limits' => $this->getLimits(),
            'features' => $this->getSupportedFeatures(),
            'validation_errors' => $this->validateSmtpConfig()
        ];
    }
}
