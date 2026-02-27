<?php

namespace Asnec\Communication\App\Services\Providers\Email;

use Asnec\Communication\App\Services\Providers\Abstracts\AbstractEmailProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class BrevoProvider extends AbstractEmailProvider
{
    private const API_URL = 'https://api.brevo.com/v3';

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
        return 'brevo';
    }

    /**
     * Options par défaut pour Brevo
     */
    protected function getDefaultOptions(): array
    {
        return [
            'from' => $this->config['from_address'] ?? 'noreply@asnec.cg',
            'from_name' => $this->config['from_name'] ?? 'ASNEC ERP',
            'content_type' => 'html',
            'track_opens' => true,
            'track_clicks' => true,
            'reply_to' => $this->config['reply_to'] ?? null,
            'tags' => []
        ];
    }

    /**
     * Clés de configuration requises pour Brevo
     */
    protected function getRequiredConfigKeys(): array
    {
        return [
            'api_key',
            'from_address'
        ];
    }

    /**
     * Construire les données d'email pour l'API Brevo
     */
    protected function buildEmailData(string $email, string $subject, string $message, array $options): array
    {
        $data = [
            'sender' => [
                'email' => $options['from'] ?? $this->defaultOptions['from'],
                'name' => $options['from_name'] ?? $this->defaultOptions['from_name']
            ],
            'to' => [
                [
                    'email' => $email,
                    'name' => $options['recipient_name'] ?? $email
                ]
            ],
            'subject' => $subject,
            'params' => $options['template_variables'] ?? []
        ];

        // Gestion du contenu selon le type
        if ($options['content_type'] === 'html') {
            $data['htmlContent'] = $message;
        } else {
            $data['textContent'] = $message;
        }

        // CC (Copie)
        if (!empty($options['cc']) && is_array($options['cc'])) {
            $data['cc'] = array_map(function($email) {
                return [
                    'email' => is_array($email) ? $email['email'] : $email,
                    'name' => is_array($email) && isset($email['name']) ? $email['name'] : (is_array($email) ? $email['email'] : $email)
                ];
            }, $options['cc']);
        }

        // BCC (Copie cachée)
        if (!empty($options['bcc']) && is_array($options['bcc'])) {
            $data['bcc'] = array_map(function($email) {
                return [
                    'email' => is_array($email) ? $email['email'] : $email,
                    'name' => is_array($email) && isset($email['name']) ? $email['name'] : (is_array($email) ? $email['email'] : $email)
                ];
            }, $options['bcc']);
        }

        // Reply-to
        if (!empty($options['reply_to'])) {
            $data['replyTo'] = [
                'email' => $options['reply_to']
            ];
        }

        // Tags pour catégorisation
        if (!empty($options['tags'])) {
            $data['tags'] = is_array($options['tags']) ? $options['tags'] : [$options['tags']];
        }

        // Pièces jointes
        if (!empty($options['attachments'])) {
            $data['attachment'] = $this->buildAttachments($options['attachments']);
        }

        // Tracking
        $data['params']['TRACK_OPENS'] = $options['track_opens'] ?? true;
        $data['params']['TRACK_CLICKS'] = $options['track_clicks'] ?? true;

        // Headers personnalisés
        if (!empty($options['headers'])) {
            $data['headers'] = $options['headers'];
        }

        return $data;
    }

    /**
     * Construire les pièces jointes au format Brevo
     */
    private function buildAttachments(array $attachments): array
    {
        $brevoAttachments = [];

        foreach ($attachments as $attachment) {
            try {
                if (is_array($attachment)) {
                    $path = $attachment['path'];
                    $name = $attachment['name'] ?? basename($path);
                } else {
                    $path = $attachment;
                    $name = basename($path);
                }

                if (!file_exists($path)) {
                    $this->logError('attachFileNotFound', new Exception("Fichier introuvable: {$path}"), ['path' => $path]);
                    continue;
                }

                // Lire et encoder le fichier en base64
                $content = file_get_contents($path);
                $base64Content = base64_encode($content);

                $brevoAttachments[] = [
                    'name' => $name,
                    'content' => $base64Content
                ];

                $this->logInfo("Pièce jointe préparée", [
                    'name' => $name,
                    'size' => filesize($path)
                ]);

            } catch (Exception $e) {
                $this->logError('attachmentError', $e, ['attachment' => $attachment]);
            }
        }

        return $brevoAttachments;
    }

    /**
     * Envoyer l'email via l'API Brevo
     */
    protected function sendEmailRequest(array $emailData): array
    {
        try {
            $this->logInfo("Envoi email Brevo", [
                'to' => $emailData['to'][0]['email'] ?? 'unknown',
                'subject' => $emailData['subject'] ?? 'no subject',
                'has_attachments' => !empty($emailData['attachment'])
            ]);

            $response = Http::withHeaders([
                'api-key' => $this->config['api_key'],
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ])
            ->timeout($this->config['timeout'] ?? 30)
            ->post(self::API_URL . '/smtp/email', $emailData);

            $statusCode = $response->status();
            $responseData = $response->json();

            if ($statusCode === 201 && isset($responseData['messageId'])) {
                return [
                    'success' => true,
                    'data' => [
                        'message_id' => $responseData['messageId'],
                        'status' => 'sent',
                        'to' => $emailData['to'][0]['email'],
                        'subject' => $emailData['subject'],
                        'sent_at' => now()->toISOString(),
                        'provider_response' => $responseData
                    ],
                    'error' => null,
                    'status_code' => $statusCode,
                    'headers' => $response->headers()
                ];
            } else {
                $errorMessage = $responseData['message'] ?? $responseData['error'] ?? 'Erreur Brevo inconnue';

                // Détection spécifique : IP du serveur non autorisée sur Brevo
                if ($this->isIpWhitelistError($errorMessage)) {
                    $serverIp = $this->getServerIp();
                    Log::critical('BrevoProvider — IP serveur non autorisée sur Brevo', [
                        'error_brevo'    => $errorMessage,
                        'status_code'    => $statusCode,
                        'server_ip'      => $serverIp,
                        'action_requise' => "Ajouter l'IP [{$serverIp}] sur https://app.brevo.com/security/authorised_ips",
                        'to'             => $emailData['to'][0]['email'] ?? 'unknown',
                        'subject'        => $emailData['subject'] ?? 'unknown',
                    ]);

                    return [
                        'success'       => false,
                        'data'          => null,
                        'error'         => "BREVO_IP_NOT_WHITELISTED: IP [{$serverIp}] non autorisée. Ajoutez-la sur https://app.brevo.com/security/authorised_ips",
                        'status_code'   => $statusCode,
                        'response_body' => $responseData,
                        'ip_whitelist_error' => true,
                    ];
                }

                Log::error('BrevoProvider — Erreur envoi email', [
                    'error'       => $errorMessage,
                    'status_code' => $statusCode,
                    'to'          => $emailData['to'][0]['email'] ?? 'unknown',
                    'response'    => $responseData,
                ]);

                return [
                    'success' => false,
                    'data' => null,
                    'error' => $errorMessage,
                    'status_code' => $statusCode,
                    'response_body' => $responseData
                ];
            }

        } catch (Exception $e) {
            $this->logError('sendEmailRequest', $e);

            return [
                'success' => false,
                'data' => null,
                'error' => 'Erreur API Brevo: ' . $e->getMessage(),
                'status_code' => 500
            ];
        }
    }

    /**
     * Parser la réponse Brevo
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
                    'provider' => 'brevo',
                    'provider_response' => $response['data']['provider_response'] ?? []
                ],
                'error' => null,
                'raw_response' => json_encode($response)
            ];
        } else {
            return [
                'success' => false,
                'data' => null,
                'error' => $response['error'] ?? 'Erreur Brevo inconnue',
                'raw_response' => json_encode($response)
            ];
        }
    }

    /**
     * Détecter si l'erreur Brevo est due à une IP non autorisée
     */
    private function isIpWhitelistError(string $message): bool
    {
        $lower = strtolower($message);
        return str_contains($lower, 'unrecognised ip')
            || str_contains($lower, 'unrecognized ip')
            || str_contains($lower, 'unauthorized ip')
            || str_contains($lower, 'ip address')
            || str_contains($lower, 'authorised ip')
            || str_contains($lower, 'authorized ip');
    }

    /**
     * Obtenir l'IP publique du serveur
     */
    private function getServerIp(): string
    {
        return $_SERVER['SERVER_ADDR']
            ?? gethostbyname(gethostname())
            ?? 'IP inconnue';
    }

    /**
     * Construire requête de vérification de statut
     */
    protected function buildStatusRequest(string $messageId): array
    {
        return [
            'message_id' => $messageId,
            'provider' => 'brevo'
        ];
    }

    /**
     * Vérifier le statut d'un email via l'API Brevo
     */
    public function checkStatus(string $messageId): array
    {
        try {
            // Brevo utilise les webhooks pour le tracking
            // Pour l'instant, on retourne un statut basique
            return [
                'success' => true,
                'data' => [
                    'message_id' => $messageId,
                    'status' => 'sent',
                    'status_description' => 'Email envoyé via Brevo (tracking via webhooks)',
                    'tracking_available' => true,
                    'last_updated' => now()->toISOString(),
                    'note' => 'Configurez les webhooks Brevo pour le tracking détaillé des ouvertures et clics'
                ],
                'error' => null
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Parser la réponse de statut
     */
    protected function parseStatusResponse(array $response): array
    {
        return [
            'success' => true,
            'data' => $response,
            'error' => null
        ];
    }

    /**
     * Envoyer avec un template Brevo
     */
    public function sendWithTemplate(string $email, string $templateId, array $variables = [], array $options = []): array
    {
        try {
            $this->logInfo("Envoi email Brevo avec template", [
                'to' => $this->maskEmail($email),
                'template_id' => $templateId,
                'variables_count' => count($variables)
            ]);

            $data = [
                'sender' => [
                    'email' => $options['from'] ?? $this->defaultOptions['from'],
                    'name' => $options['from_name'] ?? $this->defaultOptions['from_name']
                ],
                'to' => [
                    [
                        'email' => $email,
                        'name' => $options['recipient_name'] ?? $email
                    ]
                ],
                'templateId' => (int) $templateId,
                'params' => $variables
            ];

            // CC (Copie)
            if (!empty($options['cc']) && is_array($options['cc'])) {
                $data['cc'] = array_map(function($email) {
                    return [
                        'email' => is_array($email) ? $email['email'] : $email,
                        'name' => is_array($email) && isset($email['name']) ? $email['name'] : (is_array($email) ? $email['email'] : $email)
                    ];
                }, $options['cc']);
            }

            // BCC (Copie cachée)
            if (!empty($options['bcc']) && is_array($options['bcc'])) {
                $data['bcc'] = array_map(function($email) {
                    return [
                        'email' => is_array($email) ? $email['email'] : $email,
                        'name' => is_array($email) && isset($email['name']) ? $email['name'] : (is_array($email) ? $email['email'] : $email)
                    ];
                }, $options['bcc']);
            }

            // Tags
            if (!empty($options['tags'])) {
                $data['tags'] = is_array($options['tags']) ? $options['tags'] : [$options['tags']];
            }

            // Pièces jointes
            if (!empty($options['attachments'])) {
                $data['attachment'] = $this->buildAttachments($options['attachments']);
            }

            $response = Http::withHeaders([
                'api-key' => $this->config['api_key'],
                'Content-Type' => 'application/json',
                'Accept' => 'application/json'
            ])
            ->timeout($this->config['timeout'] ?? 30)
            ->post(self::API_URL . '/smtp/email', $data);

            $statusCode = $response->status();
            $responseData = $response->json();

            if ($statusCode === 201 && isset($responseData['messageId'])) {
                return [
                    'success' => true,
                    'data' => [
                        'message_id' => $responseData['messageId'],
                        'status' => 'sent',
                        'template_id' => $templateId,
                        'sent_at' => now()->toISOString(),
                        'provider' => 'brevo'
                    ],
                    'error' => null
                ];
            } else {
                $errorMessage = $responseData['message'] ?? 'Erreur template Brevo';

                return [
                    'success' => false,
                    'data' => null,
                    'error' => $errorMessage
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => 'Erreur template Brevo: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Test de connexion Brevo
     */
    public function testConnection(): array
    {
        try {
            $startTime = microtime(true);

            // Validation de la config
            $this->validateConfig();

            // Test de la clé API via endpoint account
            $response = Http::withHeaders([
                'api-key' => $this->config['api_key'],
                'Accept' => 'application/json'
            ])
            ->timeout(10)
            ->get(self::API_URL . '/account');

            $responseTime = microtime(true) - $startTime;
            $statusCode = $response->status();
            $accountData = $response->json();

            if ($statusCode === 200 && isset($accountData['email'])) {
                return [
                    'success' => true,
                    'data' => [
                        'provider' => $this->providerName,
                        'status' => 'connected',
                        'account_email' => $accountData['email'],
                        'company_name' => $accountData['companyName'] ?? 'N/A',
                        'plan_type' => $accountData['plan'][0]['type'] ?? 'unknown',
                        'credits' => $accountData['plan'][0]['credits'] ?? 'unlimited',
                        'response_time_ms' => round($responseTime * 1000, 2),
                        'api_url' => self::API_URL
                    ],
                    'error' => null
                ];
            } else {
                $errorMessage = $accountData['message'] ?? 'Clé API Brevo invalide';

                return [
                    'success' => false,
                    'error' => $errorMessage,
                    'data' => [
                        'provider' => $this->providerName,
                        'status' => 'disconnected',
                        'status_code' => $statusCode
                    ]
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => "Test Brevo échoué: " . $e->getMessage(),
                'data' => [
                    'provider' => $this->providerName,
                    'status' => 'error'
                ]
            ];
        }
    }

    /**
     * Fonctionnalités supportées par Brevo
     */
    protected function getSupportedFeatures(): array
    {
        return [
            'email',
            'bulk',
            'html',
            'text',
            'attachments',
            'templates',
            'tracking',
            'webhooks',
            'tags',
            'custom_headers',
            'reply_to',
            'scheduled_sending',
            'transactional',
            'marketing'
        ];
    }

    /**
     * Limites spécifiques Brevo
     */
    protected function getLimits(): array
    {
        return [
            'max_subject_length' => 255,
            'max_message_length' => 100 * 1024 * 1024, // 100MB
            'max_attachments' => 10,
            'max_attachment_size' => 25 * 1024 * 1024, // 25MB
            'max_bulk_recipients' => 500,
            'batch_size' => 100,
            'batch_delay_seconds' => 1,
            'daily_limit' => 'selon plan Brevo'
        ];
    }

    /**
     * Support des templates natifs
     */
    protected function supportsNativeTemplates(): bool
    {
        return true;
    }

    /**
     * Obtenir les statistiques via l'API Brevo
     */
    public function getStatistics(array $options = []): array
    {
        try {
            $startDate = $options['start_date'] ?? now()->subDays(30)->format('Y-m-d');
            $endDate = $options['end_date'] ?? now()->format('Y-m-d');

            $response = Http::withHeaders([
                'api-key' => $this->config['api_key'],
                'Accept' => 'application/json'
            ])
            ->timeout(10)
            ->get(self::API_URL . '/smtp/statistics/aggregatedReport', [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'days' => $options['days'] ?? 30
            ]);

            $statusCode = $response->status();
            $statsData = $response->json();

            if ($statusCode === 200) {
                return [
                    'success' => true,
                    'data' => [
                        'provider' => 'brevo',
                        'period' => [
                            'start' => $startDate,
                            'end' => $endDate
                        ],
                        'statistics' => $statsData,
                        'generated_at' => now()->toISOString()
                    ],
                    'error' => null
                ];
            } else {
                return [
                    'success' => false,
                    'error' => 'Impossible de récupérer les statistiques Brevo',
                    'data' => null
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Configuration recommandée pour Brevo
     */
    public static function getRecommendedConfig(): array
    {
        return [
            'api_key' => env('BREVO_API_KEY'),
            'from_address' => env('BREVO_FROM_ADDRESS', 'noreply@asnec.cg'),
            'from_name' => env('BREVO_FROM_NAME', 'ASNEC ERP'),
            'reply_to' => env('BREVO_REPLY_TO'),
            'timeout' => 30,
            'max_retries' => 3,
            'retry_delay' => 5,
            'batch_size' => 100,
            'batch_delay' => 1,
            'track_opens' => true,
            'track_clicks' => true,
            'webhook_url' => env('BREVO_WEBHOOK_URL')
        ];
    }

    /**
     * Obtenir les informations du provider
     */
    public function getProviderInfo(): array
    {
        return [
            'name' => 'Brevo',
            'type' => 'email',
            'provider_name' => $this->providerName,
            'supports' => $this->getSupportedFeatures(),
            'limits' => $this->getLimits(),
            'native_templates' => $this->supportsNativeTemplates(),
            'api_url' => self::API_URL,
            'documentation' => 'https://developers.brevo.com/docs'
        ];
    }

    /**
     * Validation de la configuration Brevo
     */
    protected function validateConfig(): void
    {
        $errors = [];

        if (empty($this->config['api_key'])) {
            $errors[] = 'Clé API Brevo requise (BREVO_API_KEY)';
        }

        if (empty($this->config['from_address']) || !filter_var($this->config['from_address'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email expéditeur valide requise';
        }

        if (!empty($errors)) {
            throw new Exception('Configuration Brevo invalide: ' . implode(', ', $errors));
        }
    }
}
