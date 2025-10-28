<?php

namespace Asnec\Communication\App\Jobs;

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
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Données du SMS à envoyer
     */
    public string $recipient;
    public string $message;
    public array $options;
    public ?int $userId;
    public ?string $reference;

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
        $this->recipient = $recipient;
        $this->message = $message;
        $this->options = $options;
        $this->userId = $userId;
        $this->reference = $reference;

        // Définir la queue selon la priorité
        $this->onQueue($this->determineQueue($options));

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
