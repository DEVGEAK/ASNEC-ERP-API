<?php

namespace Asnec\Communication\App\Services\Providers\Sms;

use Asnec\Communication\App\Services\Providers\Abstracts\AbstractSmsProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;
use SimpleXMLElement;

class WirepickProvider extends AbstractSmsProvider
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
        return 'wirepick';
    }

    /**
     * Options par défaut pour Wirepick
     */
    protected function getDefaultOptions(): array
    {
        return [
            'from' => $this->config['sender_id'] ?? 'ASNEC',
            'flash' => false,
            'unicode' => true,
            'encoding' => 'UTF-8',
            'climsgid' => null,
            'batchid' => null,
            'scheduletime' => null,
            'affiliate' => null
        ];
    }

    /**
     * Clés de configuration requises pour Wirepick
     */
    protected function getRequiredConfigKeys(): array
    {
        return ['outbound_sms_url', 'credentials'];
    }

    /**
     * Construire les données de requête pour l'API Wirepick
     */
    protected function buildRequestData(string $phone, string $message, array $options): array
    {
        $requestData = [
            'client' => $this->config['credentials']['client'],
            'password' => $this->config['credentials']['password'],
            'phone' => $this->formatPhoneForWirepick($phone),
            'text' => $message,
            'from' => $options['from'] ?? $this->config['sender_id']
        ];

        // Paramètres optionnels selon la documentation WirePick
        if (!empty($options['climsgid'])) {
            $requestData['climsgid'] = $options['climsgid'];
        }

        if (!empty($options['batchid'])) {
            $requestData['batchid'] = $options['batchid'];
        }

        if (!empty($options['scheduletime'])) {
            $requestData['scheduletime'] = $this->formatScheduleTime($options['scheduletime']);
        }

        if (!empty($options['affiliate'])) {
            $requestData['affiliate'] = $options['affiliate'];
        }

        // Message Flash selon la documentation
        if (!empty($options['flash']) && $options['flash'] === true) {
            $requestData['Flash'] = 'YES';
        }

        return $requestData;
    }

    /**
     * Envoyer la requête vers l'API Wirepick
     */
    protected function sendRequest(array $requestData): array
    {
        $timeout = $this->config['timeout'] ?? 30;
        $url = $this->config['outbound_sms_url'];

        try {
            $this->safeLog('info', 'Wirepick API Request', [
                'url' => $url,
                'phone' => $this->maskPhone($requestData['phone'] ?? ''),
                'client' => $requestData['client'] ?? '',
                'from' => $requestData['from'] ?? ''
            ]);

            // Envoi POST avec form data
            $response = Http::timeout($timeout)
                ->asForm()
                ->post($url, $requestData);

            return [
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers(),
                'success' => $response->successful(),
                'json' => $response->json() // Sûr même si pas JSON
            ];

        } catch (Exception $e) {
            $this->safeLog('error', 'Wirepick API Request Error', [
                'error' => $e->getMessage(),
                'url' => $url,
                'request_data' => $this->maskSensitiveData($requestData)
            ]);

            throw new Exception("Erreur de connexion Wirepick: " . $e->getMessage());
        }
    }

    /**
     * Parser la réponse du provider Wirepick
     * Gestion du format XML et texte selon la documentation
     */
    protected function parseResponse(array $response): array
    {
        if (!$response['success']) {
            throw new Exception("Erreur HTTP Wirepick: Code " . $response['status']);
        }

        $body = trim($response['body']);

        // LOG DÉTAILLÉ DE LA RÉPONSE POUR DEBUG
        $this->safeLog('info', 'Wirepick Response Debug', [
            'status' => $response['status'],
            'body' => $body,
            'body_length' => strlen($body),
            'is_xml' => $this->isXmlResponse($body),
            'starts_with' => substr($body, 0, 50),
            'contains_xml' => str_contains($body, 'xml'),
            'contains_sms' => str_contains($body, 'sms'),
            'contains_ok' => str_contains($body, 'OK:'),
            'contains_error' => str_contains($body, 'ERROR:')
        ]);

        // Vérifier si c'est une réponse XML
        if ($this->isXmlResponse($body)) {
            return $this->parseXmlResponse($body);
        }

        // Vérifier si c'est une réponse texte simple
        if (str_contains($body, 'OK:') || str_contains($body, 'ERROR:')) {
            return $this->parseTextResponse($body);
        }

        // Vérifier d'autres formats possibles de Wirepick
        if (is_numeric($body)) {
            // Réponse numérique simple (Message ID)
            return [
                'success' => true,
                'data' => [
                    'message_id' => $body,
                    'status' => 'accepted',
                    'provider' => 'wirepick',
                    'sent_at' => now()->toISOString(),
                    'cost' => $this->calculateCost('ACT')
                ],
                'error' => null
            ];
        }

        // Si JSON (peu probable mais possible)
        if ($jsonData = json_decode($body, true)) {
            $this->safeLog('info', 'Wirepick JSON Response detected', ['json' => $jsonData]);
            return $this->parseJsonResponse($jsonData);
        }

        // Réponse inconnue - essayer de détecter un pattern
        if (preg_match('/(\d+)/', $body, $matches)) {
            // Il y a un nombre dans la réponse, probablement un message ID
            $this->safeLog('warning', 'Wirepick unknown format but found number', [
                'body' => $body,
                'extracted_id' => $matches[1]
            ]);

            return [
                'success' => true,
                'data' => [
                    'message_id' => $matches[1],
                    'status' => 'accepted',
                    'provider' => 'wirepick',
                    'sent_at' => now()->toISOString(),
                    'cost' => $this->calculateCost('ACT'),
                    'raw_response' => $body
                ],
                'error' => null
            ];
        }

        // Si rien ne fonctionne, traiter comme une erreur
        throw new Exception("Format de réponse Wirepick non reconnu: " . substr($body, 0, 100));
    }

    /**
     * Construire requête de vérification de statut
     */
    protected function buildStatusRequest(string $messageId): array
    {
        return [
            'client' => $this->config['credentials']['client'],
            'password' => $this->config['credentials']['password'],
            'action' => 'status',
            'msgid' => $messageId
        ];
    }

    /**
     * Parser la réponse de statut
     */
    protected function parseStatusResponse(array $response): array
    {
        return $this->parseResponse($response);
    }

    /**
     * Envoyer des SMS en masse
     */
    public function sendBulk(array $recipients, string $message, array $options = []): array
    {
        try {
            // Formater les numéros pour WirePick (séparés par ; ou ,)
            $phones = implode(';', array_map([$this, 'formatPhoneForWirepick'], $recipients));

            // Utiliser les mêmes options mais avec les numéros multiples
            $bulkOptions = $options;
            $bulkOptions['phone'] = $phones;

            $requestData = $this->buildRequestData($phones, $message, $bulkOptions);
            $response = $this->sendRequest($requestData);

            return $this->parseResponse($response);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => 'wirepick'
            ];
        }
    }

    /**
     * Obtenir le solde Wirepick
     */
    public function getBalance(): array
    {
        try {
            $requestData = [
                'client' => $this->config['credentials']['client'],
                'password' => $this->config['credentials']['password']
            ];

            // URL pour récupérer le solde (selon doc Wirepick)
            $balanceUrl = str_replace('/send', '/balance', $this->config['outbound_sms_url']);

            $response = Http::timeout(30)
                ->asForm()
                ->post($balanceUrl, $requestData);

            if (!$response->successful()) {
                throw new Exception("Erreur HTTP lors de la récupération du solde");
            }

            $body = $response->body();

            // Parser le solde selon le format Wirepick
            if (preg_match('/BALANCE:(\d+(?:\.\d+)?)/', $body, $matches)) {
                $balance = (float) $matches[1];

                return [
                    'success' => true,
                    'data' => [
                        'balance' => $balance,
                        'currency' => 'EUR',
                        'provider' => 'wirepick',
                        'last_check' => now()->toISOString()
                    ],
                    'error' => null
                ];
            } else {
                return [
                    'success' => false,
                    'data' => null,
                    'error' => "Format de réponse de solde invalide: " . $body
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'data' => null,
                'error' => "Erreur récupération solde: " . $e->getMessage()
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de parsing spécifiques
    |--------------------------------------------------------------------------
    */

    /**
     * Vérifier si la réponse est au format XML
     */
    private function isXmlResponse(string $body): bool
    {
        $body = trim($body);
        return str_starts_with($body, '<?xml') ||
            str_starts_with($body, '<') ||
            str_contains($body, '<messages>') ||
            str_contains($body, '<sms>');
    }

    /**
     * Parser une réponse XML Wirepick (VERSION CORRIGÉE)
     */
    private function parseXmlResponse(string $xmlBody): array
    {
        try {
            // Nettoyer le XML si nécessaire
            $xmlBody = trim($xmlBody);

            // Log pour debug
            $this->safeLog('info', 'Parsing XML Response', [
                'xml_body' => $xmlBody,
                'length' => strlen($xmlBody)
            ]);

            $xml = new SimpleXMLElement($xmlBody);

            // FIX: Vérifier d'abord s'il y a une erreur dans le XML
            if (isset($xml->error)) {
                $errorMessage = (string) $xml->error;

                // Nettoyer le message d'erreur
                $cleanError = str_replace('ERROR: ', '', $errorMessage);

                $this->safeLog('warning', 'Wirepick XML Error Response', [
                    'error_message' => $cleanError,
                    'xml_body' => $xmlBody
                ]);

                return [
                    'success' => false,
                    'data' => null,
                    'error' => "Wirepick Error: " . $cleanError,
                    'provider' => 'wirepick',
                    'raw_response' => $xmlBody
                ];
            }

            // Vérifier différentes structures possibles pour les succès
            if (isset($xml->sms)) {
                $sms = $xml->sms;

                $messageId = (string) $sms->msgid;
                $phone = (string) $sms->phone;
                $status = (string) $sms->status;
                $country = (string) $sms->country ?? '';

                $mappedStatus = $this->mapWirepickStatus($status);

                return [
                    'success' => $mappedStatus['success'],
                    'data' => [
                        'message_id' => $messageId,
                        'phone' => $phone,
                        'status' => $mappedStatus['status'],
                        'country' => $country,
                        'provider' => 'wirepick',
                        'raw_status' => $status,
                        'sent_at' => now()->toISOString(),
                        'cost' => $this->calculateCost($status)
                    ],
                    'error' => $mappedStatus['error']
                ];
            }

            // Structure alternative : <messages><message>
            if (isset($xml->message)) {
                $message = $xml->message;
                $messageId = (string) $message->id ?? (string) $message->msgid;
                $status = (string) $message->status ?? 'ACT';

                $mappedStatus = $this->mapWirepickStatus($status);

                return [
                    'success' => $mappedStatus['success'],
                    'data' => [
                        'message_id' => $messageId,
                        'status' => $mappedStatus['status'],
                        'provider' => 'wirepick',
                        'raw_status' => $status,
                        'sent_at' => now()->toISOString(),
                        'cost' => $this->calculateCost($status)
                    ],
                    'error' => $mappedStatus['error']
                ];
            }

            // Si c'est juste un message ID dans le XML
            $xmlContent = (string) $xml;
            if (is_numeric($xmlContent)) {
                return [
                    'success' => true,
                    'data' => [
                        'message_id' => $xmlContent,
                        'status' => 'accepted',
                        'provider' => 'wirepick',
                        'sent_at' => now()->toISOString(),
                        'cost' => $this->calculateCost('ACT')
                    ],
                    'error' => null
                ];
            }

            // Log de la structure XML pour debug
            $this->safeLog('warning', 'XML structure not recognized', [
                'xml_elements' => array_keys((array) $xml),
                'xml_content' => (string) $xml,
                'xml_body' => $xmlBody
            ]);

            throw new Exception("Structure XML Wirepick non reconnue");

        } catch (Exception $e) {
            $this->safeLog('error', 'Wirepick XML Parse Error', [
                'xml_body' => $xmlBody,
                'error' => $e->getMessage(),
                'line' => $e->getLine()
            ]);

            throw new Exception("Erreur parsing XML Wirepick: " . $e->getMessage());
        }
    }

    /**
     * Parser une réponse texte Wirepick
     */
    private function parseTextResponse(string $body): array
    {
        $this->safeLog('info', 'Parsing Text Response', ['body' => $body]);

        // Format simple comme "OK:123456789" ou "ERROR:message"
        if (str_starts_with($body, 'OK:')) {
            $messageId = trim(substr($body, 3));

            return [
                'success' => true,
                'data' => [
                    'message_id' => $messageId,
                    'status' => 'accepted',
                    'provider' => 'wirepick',
                    'sent_at' => now()->toISOString(),
                    'cost' => $this->calculateCost('ACT')
                ],
                'error' => null
            ];
        }

        if (str_starts_with($body, 'ERROR:')) {
            $errorMessage = trim(substr($body, 6));
            throw new Exception("Wirepick API Error: " . $errorMessage);
        }

        // Autres formats texte possibles
        if (preg_match('/SUCCESS.*?(\d+)/', $body, $matches)) {
            return [
                'success' => true,
                'data' => [
                    'message_id' => $matches[1],
                    'status' => 'accepted',
                    'provider' => 'wirepick',
                    'sent_at' => now()->toISOString(),
                    'cost' => $this->calculateCost('ACT')
                ],
                'error' => null
            ];
        }

        throw new Exception("Format texte Wirepick non reconnu: " . $body);
    }

    /**
     * Parser une réponse JSON (si jamais)
     */
    private function parseJsonResponse(array $jsonData): array
    {
        if (isset($jsonData['success']) && $jsonData['success']) {
            return [
                'success' => true,
                'data' => [
                    'message_id' => $jsonData['message_id'] ?? $jsonData['id'] ?? 'unknown',
                    'status' => 'accepted',
                    'provider' => 'wirepick',
                    'sent_at' => now()->toISOString(),
                    'cost' => $this->calculateCost('ACT')
                ],
                'error' => null
            ];
        } else {
            throw new Exception("Erreur JSON Wirepick: " . ($jsonData['error'] ?? 'Erreur inconnue'));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de logging sécurisées
    |--------------------------------------------------------------------------
    */

    /**
     * Log sécurisé avec fallback
     */
    protected function safeLog(string $level, string $message, array $context = []): void
    {
        try {
            // Essayer d'utiliser le canal communication
            Log::channel('communication')->{$level}($message, $context);
        } catch (Exception $e) {
            // Fallback sur le canal par défaut
            Log::{$level}("[COMMUNICATION] " . $message, $context);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes utilitaires et helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Mapper les statuts WirePick selon la documentation
     */
    private function mapWirepickStatus(string $status): array
    {
        $statusMap = [
            'ACT' => ['status' => 'accepted', 'success' => true, 'error' => null],
            'BUF' => ['status' => 'buffered', 'success' => true, 'error' => null],
            'DLV' => ['status' => 'delivered', 'success' => true, 'error' => null],
            'DLG' => ['status' => 'delivered_gateway', 'success' => true, 'error' => null],
            'DLA' => ['status' => 'delivered_alert', 'success' => true, 'error' => null],
            'PACT' => ['status' => 'notification_accepted', 'success' => true, 'error' => null],
            'PAPP' => ['status' => 'delivered_pickalert', 'success' => true, 'error' => null],
            'PDLV' => ['status' => 'delivered_subscriber', 'success' => true, 'error' => null],
            'PRED' => ['status' => 'read', 'success' => true, 'error' => null],
            'SDL' => ['status' => 'scheduled', 'success' => true, 'error' => null],

            // Erreurs
            'ABS' => ['status' => 'absent_subscriber', 'success' => false, 'error' => 'Abonné absent'],
            'BLO' => ['status' => 'blocked', 'success' => false, 'error' => 'Numéro bloqué'],
            'DUP' => ['status' => 'duplicate', 'success' => false, 'error' => 'Message en double'],
            'ERD' => ['status' => 'delivery_error', 'success' => false, 'error' => 'Erreur de livraison'],
            'EXP' => ['status' => 'expired', 'success' => false, 'error' => 'Message expiré'],
            'REJ' => ['status' => 'rejected', 'success' => false, 'error' => 'Message rejeté'],
            'UNK' => ['status' => 'unknown', 'success' => false, 'error' => 'Statut inconnu']
        ];

        return $statusMap[$status] ?? ['status' => 'unknown', 'success' => false, 'error' => 'Statut inconnu: ' . $status];
    }

    /**
     * Calculer le coût d'un SMS selon le statut
     */
    private function calculateCost(string $status): float
    {
        // Coût estimé selon les statuts WirePick
        $costMap = [
            'ACT' => 0.05, // Accepté
            'DLV' => 0.05, // Livré
            'DLG' => 0.05, // Livré à la passerelle
            'DLA' => 0.05, // Livré par alerte
            'PDLV' => 0.05, // Livré à l'abonné
            'PRED' => 0.05, // Lu
            'default' => 0.05
        ];

        return $costMap[$status] ?? $costMap['default'];
    }

    /**
     * Formater le numéro pour Wirepick
     */
    private function formatPhoneForWirepick(string $phone): string
    {
        // Nettoyer le numéro
        $clean = preg_replace('/[^0-9+]/', '', $phone);

        // S'assurer que ça commence par +242 pour le Congo
        if (!str_starts_with($clean, '+')) {
            if (str_starts_with($clean, '242')) {
                $clean = '+' . $clean;
            } elseif (str_starts_with($clean, '0')) {
                $clean = '+242' . substr($clean, 1);
            } else {
                $clean = '+242' . $clean;
            }
        }

        return $clean;
    }

    /**
     * Formater la date de planification selon WirePick
     */
    private function formatScheduleTime($scheduleTime): string
    {
        if (is_string($scheduleTime)) {
            // Si c'est déjà formaté, le retourner
            if (preg_match('/^\d{12}$/', $scheduleTime) || preg_match('/^\d{4}-\d{2}-\d{2}-\d{2}-\d{2}$/', $scheduleTime)) {
                return $scheduleTime;
            }
        }

        // Si c'est un objet DateTime ou Carbon
        if ($scheduleTime instanceof \DateTime || $scheduleTime instanceof \Carbon\Carbon) {
            return $scheduleTime->format('YmdHi'); // Format yyyyMMddHHmm
        }

        // Si c'est un timestamp
        if (is_numeric($scheduleTime)) {
            return date('YmdHi', $scheduleTime);
        }

        throw new Exception("Format de date de planification invalide");
    }

    /**
     * Masquer les données sensibles dans les logs
     */
    private function maskSensitiveData(array $data): array
    {
        $masked = $data;

        if (isset($masked['password'])) {
            $masked['password'] = str_repeat('*', strlen($masked['password']));
        }

        if (isset($masked['client'])) {
            $masked['client'] = substr($masked['client'], 0, 3) . str_repeat('*', max(0, strlen($masked['client']) - 3));
        }

        if (isset($masked['phone'])) {
            $masked['phone'] = $this->maskPhone($masked['phone']);
        }

        return $masked;
    }

    /**
     * Masquer un numéro de téléphone
     */
    protected function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        return substr($phone, 0, 4) . str_repeat('*', strlen($phone) - 6) . substr($phone, -2);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de l'interface SmsProviderInterface
    |--------------------------------------------------------------------------
    */

    /**
     * Valider un numéro de téléphone
     */
    public function validatePhone(string $phone): bool
    {
        // Validation basique pour les numéros du Congo
        $cleaned = preg_replace('/[^0-9+]/', '', $phone);

        // Formats acceptés pour le Congo (+242)
        $patterns = [
            '/^\+242[0-9]{8,9}$/',  // +242XXXXXXXX
            '/^242[0-9]{8,9}$/',    // 242XXXXXXXX
            '/^0[0-9]{8,9}$/'       // 0XXXXXXXX
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $cleaned)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Vérifier le statut d'un message
     */
    public function checkStatus(string $messageId): array
    {
        try {
            $requestData = $this->buildStatusRequest($messageId);
            $response = $this->sendRequest($requestData);

            return $this->parseStatusResponse($response);

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'provider' => 'wirepick'
            ];
        }
    }

    /**
     * Obtenir les statistiques d'envoi
     */
    public function getStatistics(array $options = []): array
    {
        // TODO: Implémenter selon l'API Wirepick pour les statistiques
        return [
            'success' => true,
            'data' => [
                'provider' => 'wirepick',
                'note' => 'Statistiques non encore implémentées'
            ],
            'error' => null
        ];
    }

    /**
     * Obtenir les informations du provider
     */
    public function getProviderInfo(): array
    {
        return [
            'name' => 'Wirepick',
            'type' => 'sms',
            'supports' => ['single_sms', 'bulk_sms', 'status_check', 'balance_check', 'scheduling'],
            'limits' => [
                'max_message_length' => 160,
                'max_bulk_recipients' => 1000,
                'rate_limit' => '10/second'
            ],
            'pricing' => [
                'cost_per_sms' => 0.05,
                'currency' => 'EUR'
            ],
            'features' => [
                'flash_sms' => true,
                'unicode' => true,
                'delivery_reports' => true,
                'scheduling' => true
            ]
        ];
    }

    /**
     * Tester la connexion au provider
     */
    public function testConnection(): array
    {
        try {
            // Tester avec la méthode de récupération du solde
            $balanceResult = $this->getBalance();

            if ($balanceResult['success']) {
                return [
                    'success' => true,
                    'data' => [
                        'provider' => 'wirepick',
                        'status' => 'connected',
                        'balance' => $balanceResult['data']['balance'] ?? 'N/A',
                        'test_time' => now()->toISOString()
                    ],
                    'error' => null
                ];
            } else {
                return [
                    'success' => false,
                    'data' => null,
                    'error' => 'Test connexion échoué: ' . $balanceResult['error']
                ];
            }

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => 'Test connexion échoué: ' . $e->getMessage(),
                'data' => null
            ];
        }
    }

    /**
     * Envoyer avec template (délégué au manager)
     */
    public function sendWithTemplate(string $phone, string $templateId, array $variables = [], array $options = []): array
    {
        // Cette méthode sera gérée par le TemplateService et SmsManager
        return [
            'success' => false,
            'error' => 'Méthode sendWithTemplate doit être appelée via SmsManager',
            'data' => null
        ];
    }
}
