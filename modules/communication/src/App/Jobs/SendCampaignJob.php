<?php

namespace Asnec\Communication\App\Jobs;

use Asnec\Communication\App\Models\CommunicationCampaign;
use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Communication\App\Jobs\SendSmsJob;
use Asnec\Communication\App\Jobs\SendEmailJob;
use Asnec\Tenants\App\Traits\TenantAwareJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Exception;

class SendCampaignJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    protected int $campaignId;
    protected array $recipients;
    protected int $batchSize;
    protected int $delayBetweenBatches;
    protected array $options;
    protected string $jobId;

    /**
     * Nombre de tentatives autorisées
     */
    public int $tries = 3;

    /**
     * Délai entre tentatives (en secondes)
     */
    public int $backoff = 300; // 5 minutes

    /**
     * Timeout du job (en secondes)
     */
    public int $timeout = 1800; // 30 minutes

    /**
     * Créer une nouvelle instance du job
     */
    public function __construct(
        int $campaignId,
        array $recipients,
        int $batchSize = 50,
        int $delayBetweenBatches = 30,
        array $options = []
    ) {
        $this->campaignId = $campaignId;
        $this->recipients = $recipients;
        $this->batchSize = $batchSize;
        $this->delayBetweenBatches = $delayBetweenBatches;
        $this->options = $options;
        $this->jobId = uniqid('campaign_');

        // Utiliser une queue dédiée pour les campagnes
        $this->onQueue(config('communication.queues.campaigns', 'campaigns'));

        $this->captureTenant();
    }

    /**
     * Exécuter le job de campagne
     */
    public function handle(): void
    {
        $this->bootTenant();

        try {
            $this->logJobStart();

            // Récupérer la campagne
            $campaign = $this->getCampaign();
            if (!$campaign) {
                throw new Exception("Campagne {$this->campaignId} introuvable");
            }

            // Vérifier que la campagne peut être traitée
            $this->validateCampaignStatus($campaign);

            // Marquer la campagne comme en cours
            $campaign->start();

            // Traitement par lots
            $this->processCampaignBatches($campaign);

            // Marquer la campagne comme terminée
            $campaign->complete();

            $this->logJobSuccess();

        } catch (Exception $e) {
            $this->handleCampaignError($e);
            throw $e;
        }
    }

    /**
     * Gestion de l'échec du job
     */
    public function failed(Exception $e): void
    {
        try {
            $this->logJobFailed($e);

            // Marquer la campagne comme échouée
            $campaign = $this->getCampaign();
            if ($campaign) {
                $campaign->markAsFailed("Échec du job: " . $e->getMessage());
            }

            // Notification d'échec
            $this->notifyCampaignFailure($e);

        } catch (Exception $failedException) {
            Log::error("Erreur lors de la gestion d'échec du SendCampaignJob", [
                'campaign_id' => $this->campaignId,
                'job_id' => $this->jobId,
                'original_error' => $e->getMessage(),
                'failure_handling_error' => $failedException->getMessage()
            ]);
        }
    }

    /**
     * Récupérer la campagne
     */
    private function getCampaign(): ?CommunicationCampaign
    {
        return CommunicationCampaign::find($this->campaignId);
    }

    /**
     * Valider le statut de la campagne
     */
    private function validateCampaignStatus(CommunicationCampaign $campaign): void
    {
        if ($campaign->status !== 'scheduled' && $campaign->status !== 'running') {
            throw new Exception("Campagne non prête à être traitée (statut: {$campaign->status})");
        }

        if ($campaign->requires_approval && !$campaign->approved_at) {
            throw new Exception("Campagne en attente d'approbation");
        }

        if (empty($this->recipients)) {
            throw new Exception("Aucun destinataire à traiter");
        }
    }

    /**
     * Traiter les lots de la campagne
     */
    private function processCampaignBatches(CommunicationCampaign $campaign): void
    {
        $totalRecipients = count($this->recipients);
        $batches = array_chunk($this->recipients, $this->batchSize);
        $batchCount = count($batches);

        $this->logInfo("Début du traitement de la campagne", [
            'total_recipients' => $totalRecipients,
            'batch_count' => $batchCount,
            'batch_size' => $this->batchSize
        ]);

        foreach ($batches as $batchIndex => $batchRecipients) {
            $batchNumber = $batchIndex + 1;

            $this->logInfo("Traitement du lot {$batchNumber}/{$batchCount}", [
                'batch_size' => count($batchRecipients),
                'progress' => round(($batchNumber / $batchCount) * 100, 2) . '%'
            ]);

            // Traiter le lot
            $this->processBatch($campaign, $batchRecipients, $batchNumber);

            // Mettre à jour les compteurs de la campagne
            $this->updateCampaignCounters($campaign);

            // Délai entre les lots (sauf pour le dernier)
            if ($batchNumber < $batchCount) {
                $this->logInfo("Pause entre lots", [
                    'delay_seconds' => $this->delayBetweenBatches,
                    'next_batch_in' => $this->delayBetweenBatches . 's'
                ]);

                sleep($this->delayBetweenBatches);
            }
        }

        $this->logInfo("Traitement de la campagne terminé", [
            'total_batches_processed' => $batchCount,
            'total_recipients' => $totalRecipients
        ]);
    }

    /**
     * Traiter un lot de destinataires
     */
    private function processBatch(CommunicationCampaign $campaign, array $recipients, int $batchNumber): void
    {
        $successCount = 0;
        $errorCount = 0;

        foreach ($recipients as $recipient) {
            try {
                $this->sendToRecipient($campaign, $recipient);
                $successCount++;

            } catch (Exception $e) {
                $errorCount++;
                $this->logError("Erreur envoi destinataire", $e, [
                    'recipient' => $this->maskRecipient($campaign->channel, $recipient),
                    'batch_number' => $batchNumber
                ]);
            }
        }

        $this->logInfo("Lot {$batchNumber} traité", [
            'success_count' => $successCount,
            'error_count' => $errorCount,
            'total_in_batch' => count($recipients)
        ]);
    }

    /**
     * Envoyer à un destinataire
     */
    private function sendToRecipient(CommunicationCampaign $campaign, string $recipient): void
    {
        $options = array_merge($this->options, [
            'campaign_id' => $campaign->id,
            'priority' => $campaign->priority ?? 'normal'
        ]);

        switch ($campaign->channel) {
            case 'sms':
                SendSmsJob::dispatchTemplate(
                    $recipient,
                    $campaign->template_code,
                    $campaign->template_variables,
                    $options,
                    $campaign->created_by
                );
                break;

            case 'email':
                SendEmailJob::dispatchTemplate(
                    $recipient,
                    $campaign->template_code,
                    $campaign->template_variables,
                    $options,
                    $campaign->created_by
                );
                break;

            default:
                throw new Exception("Canal non supporté: {$campaign->channel}");
        }
    }

    /**
     * Mettre à jour les compteurs de la campagne
     */
    private function updateCampaignCounters(CommunicationCampaign $campaign): void
    {
        // Compter les logs de communication pour cette campagne
        $stats = CommunicationLog::where('campaign_id', $campaign->id)
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed,
                SUM(cost) as total_cost
            ')
            ->first();

        $campaign->update([
            'sent_count' => $stats->sent ?? 0,
            'delivered_count' => $stats->delivered ?? 0,
            'failed_count' => $stats->failed ?? 0,
            'actual_cost' => $stats->total_cost ?? 0
        ]);

        // Log de progression
        $campaign->logProgress("Lot traité - Envoyés: {$stats->sent}, Livrés: {$stats->delivered}, Échecs: {$stats->failed}");
    }

    /**
     * Gérer les erreurs de campagne
     */
    private function handleCampaignError(Exception $e): void
    {
        $this->logJobError($e);

        // Marquer la campagne comme échouée
        $campaign = $this->getCampaign();
        if ($campaign) {
            $campaign->markAsFailed($e->getMessage());
        }

        // Si c'est la dernière tentative
        if ($this->attempts() >= $this->tries) {
            $this->notifyCampaignFailure($e);
        }
    }

    /**
     * Notifier l'échec de la campagne
     */
    private function notifyCampaignFailure(Exception $e): void
    {
        $campaign = $this->getCampaign();
        if (!$campaign) {
            return;
        }

        $notificationConfig = config('communication.notifications.campaign_failures', []);
        
        if (!($notificationConfig['enabled'] ?? false)) {
            return;
        }

        $notificationData = [
            'campaign_id' => $campaign->id,
            'campaign_name' => $campaign->name,
            'channel' => $campaign->channel,
            'total_recipients' => $campaign->total_recipients,
            'sent_count' => $campaign->sent_count,
            'failed_count' => $campaign->failed_count,
            'error' => $e->getMessage(),
            'failed_at' => now()->toISOString(),
            'job_id' => $this->jobId
        ];

        Log::critical("Campagne échouée définitivement", $notificationData);

        // Notification par email à l'admin
        if ($adminEmail = $notificationConfig['admin_email'] ?? null) {
            try {
                SendEmailJob::dispatchEmail(
                    $adminEmail,
                    'Échec campagne - ' . $campaign->name,
                    "Une campagne de communication a échoué définitivement.\n\n" .
                    "Détails:\n" .
                    "- ID: {$campaign->id}\n" .
                    "- Nom: {$campaign->name}\n" .
                    "- Canal: {$campaign->channel}\n" .
                    "- Destinataires: {$campaign->total_recipients}\n" .
                    "- Envoyés: {$campaign->sent_count}\n" .
                    "- Échecs: {$campaign->failed_count}\n" .
                    "- Erreur: {$e->getMessage()}\n" .
                    "- Job ID: {$this->jobId}\n\n" .
                    "Veuillez vérifier la configuration et relancer manuellement si nécessaire.",
                    ['priority' => 'high']
                );
            } catch (Exception $notificationException) {
                Log::error("Impossible d'envoyer la notification d'échec de campagne", [
                    'notification_error' => $notificationException->getMessage(),
                    'campaign_id' => $campaign->id
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Utilitaires
    |--------------------------------------------------------------------------
    */

    /**
     * Masquer un destinataire selon le canal
     */
    private function maskRecipient(string $channel, string $recipient): string
    {
        return match ($channel) {
            'sms' => $this->maskPhone($recipient),
            'email' => $this->maskEmail($recipient),
            default => str_repeat('*', strlen($recipient))
        };
    }

    /**
     * Masquer un numéro de téléphone
     */
    private function maskPhone(string $phone): string
    {
        if (strlen($phone) <= 4) {
            return str_repeat('*', strlen($phone));
        }
        return substr($phone, 0, 2) . str_repeat('*', strlen($phone) - 4) . substr($phone, -2);
    }

    /**
     * Masquer une adresse email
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
     * Log du démarrage du job
     */
    private function logJobStart(): void
    {
        Log::channel('communication')->info("SendCampaignJob started", [
            'job_id' => $this->jobId,
            'campaign_id' => $this->campaignId,
            'recipients_count' => count($this->recipients),
            'batch_size' => $this->batchSize,
            'delay_between_batches' => $this->delayBetweenBatches,
            'attempt' => $this->attempts(),
            'max_attempts' => $this->tries
        ]);
    }

    /**
     * Log du succès du job
     */
    private function logJobSuccess(): void
    {
        Log::channel('communication')->info("SendCampaignJob completed successfully", [
            'job_id' => $this->jobId,
            'campaign_id' => $this->campaignId,
            'recipients_count' => count($this->recipients),
            'completed_at' => now()->toISOString()
        ]);
    }

    /**
     * Log de l'échec du job
     */
    private function logJobError(Exception $e): void
    {
        Log::channel('communication')->error("SendCampaignJob failed", [
            'job_id' => $this->jobId,
            'campaign_id' => $this->campaignId,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'attempt' => $this->attempts(),
            'failed_at' => now()->toISOString()
        ]);
    }

    /**
     * Log de l'échec définitif du job
     */
    private function logJobFailed(Exception $e): void
    {
        Log::channel('communication')->error("SendCampaignJob failed permanently", [
            'job_id' => $this->jobId,
            'campaign_id' => $this->campaignId,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'total_attempts' => $this->attempts(),
            'failed_at' => now()->toISOString()
        ]);
    }

    /**
     * Log d'informations générales
     */
    private function logInfo(string $message, array $context = []): void
    {
        Log::channel('communication')->info("SendCampaignJob - {$message}", array_merge([
            'job_id' => $this->jobId,
            'campaign_id' => $this->campaignId,
            'timestamp' => now()->toISOString()
        ], $context));
    }

    /**
     * Log d'erreurs spécifiques
     */
    private function logError(string $message, Exception $e, array $context = []): void
    {
        Log::channel('communication')->error("SendCampaignJob - {$message}", array_merge([
            'job_id' => $this->jobId,
            'campaign_id' => $this->campaignId,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'timestamp' => now()->toISOString()
        ], $context));
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes statiques pour dispatch
    |--------------------------------------------------------------------------
    */

    /**
     * Dispatcher une campagne complète
     */
    public static function dispatchCampaign(
        int $campaignId,
        array $recipients,
        int $batchSize = 50,
        int $delayBetweenBatches = 30,
        array $options = []
    ): void {
        self::dispatch($campaignId, $recipients, $batchSize, $delayBetweenBatches, $options);
    }

    /**
     * Dispatcher une campagne avec configuration par défaut
     */
    public static function dispatchCampaignWithDefaults(
        int $campaignId,
        array $recipients,
        array $options = []
    ): void {
        $config = config('communication.campaigns', []);
        $batchSize = $options['batch_size'] ?? $config['default_batch_size'] ?? 50;
        $delay = $options['delay_between_batches'] ?? $config['default_batch_delay'] ?? 30;

        self::dispatch($campaignId, $recipients, $batchSize, $delay, $options);
    }

    /**
     * Dispatcher une campagne urgente (priorité haute)
     */
    public static function dispatchUrgentCampaign(
        int $campaignId,
        array $recipients,
        array $options = []
    ): void {
        $options['priority'] = 'urgent';
        $options['batch_size'] = $options['batch_size'] ?? 25; // Lots plus petits
        $options['delay_between_batches'] = $options['delay_between_batches'] ?? 15; // Délai plus court

        self::dispatchCampaignWithDefaults($campaignId, $recipients, $options);
    }

    /**
     * Obtenir les statistiques d'une campagne
     */
    public static function getCampaignStatistics(int $campaignId): array
    {
        try {
            $campaign = CommunicationCampaign::find($campaignId);
            if (!$campaign) {
                return [
                    'success' => false,
                    'error' => 'Campagne introuvable',
                    'data' => null
                ];
            }

            $stats = CommunicationLog::where('campaign_id', $campaignId)
                ->selectRaw('
                    COUNT(*) as total,
                    SUM(CASE WHEN status = "sent" THEN 1 ELSE 0 END) as sent,
                    SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered,
                    SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed,
                    SUM(cost) as total_cost,
                    AVG(cost) as avg_cost
                ')
                ->first();

            $progress = $campaign->total_recipients > 0 
                ? round(($stats->sent / $campaign->total_recipients) * 100, 2)
                : 0;

            return [
                'success' => true,
                'data' => [
                    'campaign_id' => $campaignId,
                    'campaign_name' => $campaign->name,
                    'status' => $campaign->status,
                    'total_recipients' => $campaign->total_recipients,
                    'sent_count' => $stats->sent ?? 0,
                    'delivered_count' => $stats->delivered ?? 0,
                    'failed_count' => $stats->failed ?? 0,
                    'progress_percentage' => $progress,
                    'total_cost' => $stats->total_cost ?? 0,
                    'avg_cost_per_message' => $stats->avg_cost ?? 0,
                    'success_rate' => ($stats->sent + $stats->failed) > 0 
                        ? round(($stats->sent / ($stats->sent + $stats->failed)) * 100, 2)
                        : 0,
                    'delivery_rate' => $stats->sent > 0 
                        ? round(($stats->delivered / $stats->sent) * 100, 2)
                        : 0,
                    'created_at' => $campaign->created_at,
                    'started_at' => $campaign->started_at,
                    'completed_at' => $campaign->completed_at
                ]
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null
            ];
        }
    }
} 