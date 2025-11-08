<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Communication\App\Jobs\SendSmsJob;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class SmsService
{
    protected SmsManager $smsManager;

    // Limite de caractères pour un SMS standard
    const SMS_MAX_LENGTH = 160;
    const SMS_MAX_LENGTH_UNICODE = 70; // Pour les caractères spéciaux

    public function __construct(SmsManager $smsManager)
    {
        $this->smsManager = $smsManager;
    }

    /**
     * Envoyer un SMS simple
     *
     * @param array $data
     * @return array
     */
    public function sendSms(array $data): array
    {
        try {
            DB::beginTransaction();

            // Valider la longueur du message
            $this->validateMessageLength($data['message']);

            // Créer le log de communication
            $log = $this->createCommunicationLog([
                'recipient' => $data['phone'],
                'message' => $data['message'],
                'lead_id' => $data['lead_id'] ?? null,
                'opportunite_id' => $data['opportunite_id'] ?? null,
                'status' => 'pending',
            ]);

            // Dispatcher le job d'envoi asynchrone
            // Le constructeur attend: recipient, message, options, userId, reference
            $options = array_merge($data['options'] ?? [], [
                'log_id' => $log->id,
                'lead_id' => $data['lead_id'] ?? null,
                'opportunite_id' => $data['opportunite_id'] ?? null,
            ]);

            SendSmsJob::dispatch(
                $data['phone'],           // recipient
                $data['message'],         // message
                $options,                 // options
                Auth::id() ?? 1,          // userId
                'lead-' . ($data['lead_id'] ?? 'none')  // reference
            );

            // Mettre à jour date_derniere_interaction du lead si applicable
            if (!empty($data['lead_id'])) {
                $lead = \Asnec\Crm\App\Models\Lead::find($data['lead_id']);
                if ($lead) {
                    $lead->date_derniere_interaction = now();
                    $lead->saveQuietly();
                }

                // Enregistrer dans l'historique du lead
                \Asnec\Crm\App\Models\HistoriqueLead::log(
                    $data['lead_id'],
                    'sms_sent',
                    "SMS envoyé au " . $data['phone'] . " : " . (strlen($data['message']) > 50
                        ? substr($data['message'], 0, 50) . "..."
                        : $data['message']),
                    [
                        'entity_type' => 'sms',
                        'recipient' => $data['phone'],
                        'message' => $data['message'],
                        'log_id' => $log->id,
                    ]
                );
            }

            // Enregistrer dans l'historique de l'opportunité si applicable
            if (!empty($data['opportunite_id'])) {
                $description = "SMS envoyé au " . $data['phone'] . " : " . (strlen($data['message']) > 50
                    ? substr($data['message'], 0, 50) . "..."
                    : $data['message']);

                \Asnec\Crm\App\Models\HistoriqueOpportunite::log(
                    $data['opportunite_id'],
                    'sms_sent',
                    null,
                    null,
                    null,
                    [
                        'entity_type' => 'sms',
                        'recipient' => $data['phone'],
                        'message' => $data['message'],
                        'description' => $description,
                        'log_id' => $log->id,
                    ]
                );
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'SMS ajouté à la file d\'envoi',
                'log_id' => $log->id,
                'data' => [
                    'phone' => $data['phone'],
                    'status' => 'queued',
                ],
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'envoi de SMS: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Récupérer l'historique des SMS
     *
     * @param array $filters
     * @return array
     */
    public function getSmsLogs(array $filters): array
    {
        $query = CommunicationLog::where('channel', 'sms');

        if (!empty($filters['lead_id'])) {
            $query->where('lead_id', $filters['lead_id']);
        }

        if (!empty($filters['opportunite_id'])) {
            $query->where('opportunite_id', $filters['opportunite_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('created_at', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('created_at', '<=', $filters['to_date']);
        }

        $limit = $filters['limit'] ?? 50;

        return $query->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Récupérer le statut d'un SMS
     *
     * @param int $id
     * @return array
     */
    public function getSmsStatus($id): array
    {
        $log = CommunicationLog::findOrFail($id);

        return [
            'id' => $log->id,
            'status' => $log->status,
            'recipient' => $log->recipient,
            'message' => $log->message,
            'sent_at' => $log->sent_at,
            'error' => $log->error_message,
        ];
    }

    /**
     * Tester la connexion SMS
     *
     * @return array
     */
    public function testSmsConnection(): array
    {
        try {
            // Tester la connexion avec le provider
            $result = $this->smsManager->testAllProviders();

            return [
                'success' => $result['success'] ?? false,
                'message' => $result['success']
                    ? 'Connexion SMS réussie'
                    : 'Échec de la connexion SMS',
                'details' => $result,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur de connexion SMS',
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Obtenir les limites de caractères
     *
     * @return array
     */
    public function getSmsLimits(): array
    {
        return [
            'max_length_standard' => self::SMS_MAX_LENGTH,
            'max_length_unicode' => self::SMS_MAX_LENGTH_UNICODE,
            'info' => 'Les messages avec caractères spéciaux sont limités à 70 caractères',
        ];
    }

    /**
     * Calculer le nombre de SMS nécessaires
     *
     * @param string $message
     * @return array
     */
    public function calculateSmsCount(string $message): array
    {
        $length = mb_strlen($message);
        $hasUnicode = $this->hasUnicodeCharacters($message);

        $maxLength = $hasUnicode ? self::SMS_MAX_LENGTH_UNICODE : self::SMS_MAX_LENGTH;
        $smsCount = ceil($length / $maxLength);

        return [
            'message_length' => $length,
            'has_unicode' => $hasUnicode,
            'max_length' => $maxLength,
            'sms_count' => $smsCount,
            'characters_remaining' => $maxLength - ($length % $maxLength),
        ];
    }

    /**
     * Créer un log de communication
     *
     * @param array $data
     * @return CommunicationLog
     */
    protected function createCommunicationLog(array $data): CommunicationLog
    {
        return CommunicationLog::create([
            'channel' => 'sms',
            'type' => 'sms',
            'provider' => 'wirepick',
            'recipient' => $data['recipient'],
            'message' => $data['message'],
            'status' => $data['status'],
            'lead_id' => $data['lead_id'] ?? null,
            'opportunite_id' => $data['opportunite_id'] ?? null,
            'user_id' => Auth::id() ?? 1,
            'created_by' => Auth::id() ?? 1,
            'metadata' => json_encode([
                'user_agent' => request()->userAgent() ?? 'Unknown',
                'ip' => request()->ip() ?? '127.0.0.1',
            ]),
        ]);
    }

    /**
     * Valider la longueur du message
     *
     * @param string $message
     * @return void
     * @throws Exception
     */
    protected function validateMessageLength(string $message): void
    {
        $length = mb_strlen($message);
        $hasUnicode = $this->hasUnicodeCharacters($message);
        $maxLength = $hasUnicode ? self::SMS_MAX_LENGTH_UNICODE : self::SMS_MAX_LENGTH;

        if ($length > $maxLength) {
            throw new Exception("Message trop long. Maximum: {$maxLength} caractères" . ($hasUnicode ? ' (caractères spéciaux détectés)' : ''));
        }
    }

    /**
     * Vérifier si le message contient des caractères unicode
     *
     * @param string $message
     * @return bool
     */
    protected function hasUnicodeCharacters(string $message): bool
    {
        // Pour simplifier, on considère qu'un message contient de l'unicode
        // si sa longueur en octets diffère de sa longueur en caractères
        // ou s'il contient des caractères non-ASCII
        return mb_strlen($message) !== strlen($message) ||
               preg_match('/[^\x00-\x7F]/', $message);
    }
}
