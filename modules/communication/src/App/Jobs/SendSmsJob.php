<?php

namespace Asnec\Communication\App\Jobs;

use Asnec\Tenants\App\Traits\TenantAwareJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Asnec\Communication\App\Services\CommunicationManager;
use Exception;

class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    /**
     * Données du SMS à envoyer
     */
    public string $recipient;
    public string $message;
    public array $options;
    public ?int $userId;
    public ?string $reference;
    public ?int $leadId;
    public ?int $opportuniteId;

    /**
     * Configuration du job
     */
    public $timeout = 60;
    public $tries = 3;
    public $maxExceptions = 2;
    public $backoff = [10, 30, 60]; // Retry après 10s, 30s, 60s

    /**
     * Créer une nouvelle instance du job
     */
    public function __construct(
        string $recipient,
        string $message,
        array $options = [],
        ?int $userId = null,
        ?string $reference = null
    ) {
        $this->recipient    = $recipient;
        $this->message      = $message;
        $this->options      = $options;
        $this->userId       = $userId;
        $this->reference    = $reference;
        $this->leadId       = $options['lead_id'] ?? null;
        $this->opportuniteId = $options['opportunite_id'] ?? null;

        // Définir la queue selon la priorité
        $this->onQueue($this->determineQueue($options));

        $this->captureTenant();

        Log::info('SendSmsJob créé', [
            'recipient' => $this->maskPhone($recipient),
            'message_length' => strlen($message),
            'queue' => $this->queue,
            'user_id' => $userId,
            'reference' => $reference
        ]);
    }

    /**
     * Exécuter le job
     */
    public function handle(CommunicationManager $communicationManager): void
    {
        $this->bootTenant();

        try {
            Log::info('SendSmsJob - Début traitement', [
                'job_id' => $this->job?->getJobId(),
                'attempt' => $this->attempts(),
                'recipient' => $this->maskPhone($this->recipient),
                'message_length' => strlen($this->message),
                'user_id' => $this->userId
            ]);

            // Ajouter des métadonnées au SMS
            $enrichedOptions = array_merge($this->options, [
                'job_id' => $this->job?->getJobId(),
                'user_id' => $this->userId,
                'reference' => $this->reference,
                'attempt' => $this->attempts(),
                'queued_at' => now()->toISOString()
            ]);

            // Envoyer le SMS via CommunicationManager
            $result = $communicationManager->send(
                'sms',
                $this->recipient,
                $this->message,
                $enrichedOptions
            );

            if ($result['success']) {
                Log::info('SendSmsJob - SMS envoyé avec succès', [
                    'job_id' => $this->job?->getJobId(),
                    'message_id' => $result['data']['message_id'] ?? null,
                    'recipient' => $this->maskPhone($this->recipient),
                    'cost' => $result['data']['cost'] ?? null,
                    'provider' => $result['data']['provider'] ?? null,
                    'log_id' => $enrichedOptions['log_id'] ?? null
                ]);

                // Mettre à jour le log de communication
                $this->updateCommunicationLog($enrichedOptions['log_id'] ?? null, 'sent', $result);

                // Intégration CRM : log historique + date interaction
                if ($this->leadId) {
                    $this->createLeadHistorique();
                    $this->updateLeadInteractionDate();
                }

                if ($this->opportuniteId) {
                    $this->createOpportuniteHistorique();
                }

                // Marquer le job comme réussi
                $this->delete();

            } else {
                // SMS échoué - lancer une exception pour déclencher le retry
                throw new Exception('Échec envoi SMS: ' . $result['error']);
            }

        } catch (Exception $e) {
            Log::error('SendSmsJob - Erreur lors du traitement', [
                'job_id' => $this->job?->getJobId(),
                'attempt' => $this->attempts(),
                'max_tries' => $this->tries,
                'recipient' => $this->maskPhone($this->recipient),
                'error' => $e->getMessage(),
                'user_id' => $this->userId
            ]);

            // Si c'est la dernière tentative, logguer l'échec final
            if ($this->attempts() >= $this->tries) {
                Log::critical('SendSmsJob - Échec final après tous les essais', [
                    'job_id' => $this->job?->getJobId(),
                    'recipient' => $this->maskPhone($this->recipient),
                    'message' => $this->message,
                    'total_attempts' => $this->attempts(),
                    'final_error' => $e->getMessage()
                ]);

                // Optionnel : Notifier les administrateurs
                $this->notifyAdminsOfFailure($e);
            }

            // Re-lancer l'exception pour que Laravel gère le retry
            throw $e;
        }
    }

    /**
     * Gérer l'échec du job après tous les essais
     */
    public function failed(?Exception $exception): void
    {
        Log::critical('SendSmsJob - Job échoué définitivement', [
            'job_id' => $this->job?->getJobId(),
            'recipient' => $this->maskPhone($this->recipient),
            'message' => $this->message,
            'exception' => $exception?->getMessage(),
            'attempts_made' => $this->attempts(),
            'user_id' => $this->userId
        ]);

        // Mettre à jour le log de communication
        $logId = $this->options['log_id'] ?? null;
        $this->updateCommunicationLog($logId, 'failed', [
            'error' => $exception?->getMessage() ?? 'Échec après tous les essais'
        ]);

        // Optionnel : Créer une notification pour l'utilisateur
        // ou ajouter le SMS dans une table d'échecs pour retry manuel
    }

    /**
     * Déterminer la queue selon la priorité
     */
    private function determineQueue(array $options): string
    {
        $priority = $options['priority'] ?? 'normal';

        return match($priority) {
            'urgent' => 'sms-urgent',
            'high' => 'sms-high',
            'normal' => 'sms',
            'low' => 'sms-low',
            default => 'sms'
        };
    }

    /**
     * Masquer le numéro de téléphone pour les logs
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        return substr($phone, 0, 4) . str_repeat('*', strlen($phone) - 6) . substr($phone, -2);
    }

    /**
     * Notifier les administrateurs en cas d'échec final
     */
    private function notifyAdminsOfFailure(Exception $exception): void
    {
        try {
            // Envoyer une notification aux admins (email, Slack, etc.)
            $adminEmail = config('communication.notifications.job_failures.admin_email');

            if ($adminEmail) {
                Log::info('Notification admin SMS échec envoyée', [
                    'recipient' => $this->maskPhone($this->recipient),
                    'admin_email' => $adminEmail
                ]);

                // TODO: Implémenter notification email/Slack
            }
        } catch (Exception $e) {
            Log::error('Erreur notification admin', ['error' => $e->getMessage()]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Intégration CRM
    |--------------------------------------------------------------------------
    */

    /**
     * Enregistrer dans l'historique du lead (HistoriqueLead)
     */
    private function createLeadHistorique(): void
    {
        try {
            if (!class_exists(\Asnec\Crm\App\Models\HistoriqueLead::class)) {
                Log::warning('HistoriqueLead model not found, skipping SMS historique creation');
                return;
            }

            $action      = $this->options['historique_action'] ?? 'sms_sent';
            $description = $this->options['historique_description']
                ?? "SMS envoyé : " . mb_substr($this->message, 0, 80) . (mb_strlen($this->message) > 80 ? '…' : '');

            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $this->leadId,
                $action,
                $description,
                [
                    'entity_type' => 'sms',
                    'recipient'   => $this->maskPhone($this->recipient),
                    'message'     => mb_substr($this->message, 0, 160),
                ]
            );
        } catch (Exception $e) {
            Log::error('Failed to create HistoriqueLead for SMS', [
                'lead_id' => $this->leadId,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * Mettre à jour date_derniere_interaction du lead
     */
    private function updateLeadInteractionDate(): void
    {
        try {
            if (!class_exists(\Asnec\Crm\App\Models\Lead::class)) {
                return;
            }

            \Asnec\Crm\App\Models\Lead::where('id', $this->leadId)
                ->update(['date_derniere_interaction' => now()]);
        } catch (Exception $e) {
            Log::error('Failed to update Lead interaction date for SMS', [
                'lead_id' => $this->leadId,
                'error'   => $e->getMessage(),
            ]);
        }
    }

    /**
     * Enregistrer dans l'historique de l'opportunité
     */
    private function createOpportuniteHistorique(): void
    {
        try {
            if (!class_exists(\Asnec\Crm\App\Models\HistoriqueOpportunite::class)) {
                return;
            }

            \Asnec\Crm\App\Models\HistoriqueOpportunite::log(
                $this->opportuniteId,
                'sms_sent',
                null,
                null,
                null,
                [
                    'entity_type' => 'sms',
                    'recipient'   => $this->maskPhone($this->recipient),
                    'message'     => mb_substr($this->message, 0, 160),
                ]
            );
        } catch (Exception $e) {
            Log::error('Failed to create HistoriqueOpportunite for SMS', [
                'opportunite_id' => $this->opportuniteId,
                'error'          => $e->getMessage(),
            ]);
        }
    }

    /**
     * Méthodes statiques pour faciliter la création
     */

    /**
     * Envoyer un SMS immédiatement (sync)
     */
    public static function sendNow(
        string $recipient,
        string $message,
        array $options = [],
        ?int $userId = null
    ): array {
        $communicationManager = app(CommunicationManager::class);

        return $communicationManager->send('sms', $recipient, $message, array_merge($options, [
            'user_id' => $userId,
            'sync' => true
        ]));
    }

    /**
     * Envoyer un SMS en arrière-plan (async)
     */
    public static function sendLater(
        string $recipient,
        string $message,
        array $options = [],
        ?int $userId = null,
        ?string $reference = null
    ): string {
        $job = new self($recipient, $message, $options, $userId, $reference);

        dispatch($job);

        return $job->job?->getJobId() ?? 'unknown';
    }

    /**
     * Envoyer un SMS avec délai
     */
    public static function sendDelayed(
        string $recipient,
        string $message,
        int $delayMinutes,
        array $options = [],
        ?int $userId = null
    ): string {
        $job = new self($recipient, $message, $options, $userId);

        dispatch($job->delay(now()->addMinutes($delayMinutes)));

        return $job->job?->getJobId() ?? 'unknown';
    }

    /**
     * Envoyer un SMS urgent (priorité haute)
     */
    public static function sendUrgent(
        string $recipient,
        string $message,
        ?int $userId = null
    ): string {
        return self::sendLater($recipient, $message, ['priority' => 'urgent'], $userId, 'urgent');
    }

    /**
     * Dispatcher un SMS (alias sémantique de sendLater)
     * Utilisé par les campagnes, les modules CRM, etc.
     */
    public static function dispatchSms(
        string $recipient,
        string $message,
        array $options = [],
        ?int $userId = null,
        ?string $reference = null
    ): string {
        return self::sendLater($recipient, $message, $options, $userId, $reference);
    }

    /**
     * Dispatcher un SMS depuis un template
     * Le template est résolu par le CommunicationManager via options['template_code']
     */
    public static function dispatchTemplate(
        string $recipient,
        string $templateCode,
        array $variables = [],
        array $options = [],
        ?int $userId = null
    ): string {
        $options['template_code']      = $templateCode;
        $options['template_variables'] = $variables;

        return self::sendLater($recipient, '', $options, $userId, $templateCode);
    }

    /**
     * Mettre à jour le log de communication
     */
    private function updateCommunicationLog(?int $logId, string $status, array $result = []): void
    {
        if (!$logId) {
            return;
        }

        try {
            $log = \Asnec\Communication\App\Models\CommunicationLog::find($logId);

            if ($log) {
                $log->status = $status;
                $log->sent_at = now();

                if ($status === 'failed') {
                    $log->error_message = $result['error'] ?? 'Erreur inconnue';
                    $log->failed_at = now();
                }

                if (!empty($result['data']['external_id'])) {
                    $log->external_id = $result['data']['external_id'];
                }

                if (!empty($result['data'])) {
                    $log->provider_response = json_encode($result['data']);
                }

                $log->save();
            }
        } catch (Exception $e) {
            Log::error('Erreur mise à jour log communication', [
                'log_id' => $logId,
                'error' => $e->getMessage()
            ]);
        }
    }
}
