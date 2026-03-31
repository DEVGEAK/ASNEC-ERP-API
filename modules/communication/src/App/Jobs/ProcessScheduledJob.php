<?php

namespace Asnec\Communication\App\Jobs;

use Asnec\Communication\App\Services\CommunicationManager;
use Asnec\Communication\App\Models\CommunicationSchedule;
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

class ProcessScheduledJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    protected int $batchSize;
    protected int $maxProcessingTime;
    protected bool $respectWorkingHours;
    protected array $config;
    protected bool $enableMetrics;

    /**
     * Nombre de tentatives autorisées
     */
    public int $tries = 1; // Pas de retry pour ce job système

    /**
     * Timeout du job (en secondes)
     */
    public int $timeout = 900; // 15 minutes

    /**
     * Créer une nouvelle instance du job
     */
    public function __construct(array $options = [])
    {
        $this->config = config('communication.scheduling', []);
        $this->batchSize = $options['batch_size'] ?? $this->config['batch_size'] ?? 100;
        $this->maxProcessingTime = $options['max_processing_time'] ?? 600; // 10 minutes max
        $this->respectWorkingHours = $options['respect_working_hours'] ?? ($this->config['working_hours']['enabled'] ?? true);
        $this->enableMetrics = $options['enable_metrics'] ?? true;

        // Utiliser une queue dédiée pour les jobs système
        $this->onQueue(config('communication.queues.scheduled', 'scheduled'));

        $this->captureTenant();
    }

    /**
     * Exécuter le job de traitement des communications planifiées
     */
    public function handle(): void
    {
        $this->bootTenant();

        $startTime = microtime(true);
        $jobId = $this->job?->getJobId() ?? uniqid();

        try {
            $this->logJobStart($jobId);

            // Vérifier si le système est activé
            if (!($this->config['enabled'] ?? true)) {
                $this->logInfo("Système de planification désactivé", [], $jobId);
                return;
            }

            // Vérifier les heures de travail si configuré
            if ($this->respectWorkingHours && !$this->isWithinWorkingHours()) {
                $this->logInfo("Hors heures de travail - planification suspendue", [], $jobId);
                return;
            }

            // Vérifier le verrouillage pour éviter les exécutions concurrentes
            if (!$this->acquireLock($jobId)) {
                $this->logWarning("Job déjà en cours d'exécution - sortie", [], $jobId);
                return;
            }

            // Traitement principal
            $processedCount = $this->processScheduledCommunications($jobId);

            // Nettoyage des anciennes entrées
            $cleanedCount = $this->cleanupOldSchedules($jobId);

            // Mise à jour des métriques
            if ($this->enableMetrics) {
                $this->updateMetrics($processedCount, $cleanedCount, $jobId);
            }

            $executionTime = microtime(true) - $startTime;

            $this->logJobSuccess([
                'processed_communications' => $processedCount,
                'cleaned_schedules' => $cleanedCount,
                'execution_time_seconds' => round($executionTime, 2),
                'batch_size' => $this->batchSize,
                'job_id' => $jobId
            ], $jobId);

        } catch (Exception $e) {
            $this->logJobError($e, $jobId);
            throw $e;
        } finally {
            // Libérer le verrou
            $this->releaseLock($jobId);
        }
    }

    /**
     * Acquérir un verrou pour éviter les exécutions concurrentes
     */
    private function acquireLock(string $jobId): bool
    {
        $lockKey = "communication_scheduler_lock.{$this->tenantSlug}";
        $lockTimeout = 900; // 15 minutes

        return Cache::add($lockKey, $jobId, $lockTimeout);
    }

    /**
     * Libérer le verrou
     */
    private function releaseLock(string $jobId): void
    {
        $lockKey = "communication_scheduler_lock.{$this->tenantSlug}";
        $currentLock = Cache::get($lockKey);

        if ($currentLock === $jobId) {
            Cache::forget($lockKey);
        }
    }

    /**
     * Traiter les communications planifiées
     */
    private function processScheduledCommunications(string $jobId): int
    {
        $processedCount = 0;
        $startTime = microtime(true);
        $batchNumber = 0;

        do {
            $batchNumber++;
            
            // Récupérer un lot de communications à traiter
            $scheduledItems = $this->getScheduledItems();

            if ($scheduledItems->isEmpty()) {
                break;
            }

            $this->logInfo("Traitement du lot #{$batchNumber}", [
                'batch_size' => $scheduledItems->count(),
                'first_scheduled_at' => $scheduledItems->first()->scheduled_at,
                'last_scheduled_at' => $scheduledItems->last()->scheduled_at,
                'total_processed' => $processedCount
            ], $jobId);

            // Traiter chaque élément du lot
            foreach ($scheduledItems as $schedule) {
                try {
                    $this->processScheduledItem($schedule, $jobId);
                    $processedCount++;

                } catch (Exception $e) {
                    $this->handleScheduleError($schedule, $e, $jobId);
                }

                // Vérifier le temps maximum de traitement
                if ((microtime(true) - $startTime) > $this->maxProcessingTime) {
                    $this->logInfo("Temps maximum de traitement atteint", [
                        'processed_count' => $processedCount,
                        'max_time' => $this->maxProcessingTime,
                        'batch_number' => $batchNumber
                    ], $jobId);
                    break 2; // Sortir des deux boucles
                }
            }

            // Petite pause entre les lots pour éviter la surcharge
            if ($scheduledItems->count() === $this->batchSize) {
                usleep(100000); // 100ms
            }

        } while ($scheduledItems->count() === $this->batchSize);

        return $processedCount;
    }

    /**
     * Récupérer les communications planifiées à traiter
     */
    private function getScheduledItems()
    {
        return CommunicationSchedule::where('status', 'pending')
            ->where('scheduled_at', '<=', now())
            ->where('attempts', '<', DB::raw('max_attempts'))
            ->orderBy('priority', 'desc') // Urgent en premier
            ->orderBy('scheduled_at', 'asc') // Plus ancien en premier
            ->limit($this->batchSize)
            ->lockForUpdate() // Éviter la concurrence
            ->get();
    }

    /**
     * Traiter un élément planifié
     */
    private function processScheduledItem(CommunicationSchedule $schedule, string $jobId): void
    {
        $this->logInfo("Traitement communication planifiée", [
            'schedule_id' => $schedule->id,
            'channel' => $schedule->channel,
            'recipient' => $this->maskRecipient($schedule->channel, $schedule->recipient),
            'template_code' => $schedule->template_code,
            'scheduled_at' => $schedule->scheduled_at,
            'attempt' => $schedule->attempts + 1,
            'max_attempts' => $schedule->max_attempts
        ], $jobId);

        // Marquer comme en cours de traitement
        $schedule->update([
            'status' => 'processing',
            'attempts' => $schedule->attempts + 1,
            'processed_at' => now()
        ]);

        try {
            // Dispatcher le job approprié selon le canal
            $jobResult = $this->dispatchCommunicationJob($schedule);

            // Marquer comme envoyé
            $schedule->update([
                'status' => 'sent',
                'error_message' => null
            ]);

            $this->logInfo("Communication planifiée envoyée avec succès", [
                'schedule_id' => $schedule->id,
                'channel' => $schedule->channel,
                'job_dispatched' => $jobResult['job_type'] ?? 'unknown'
            ], $jobId);

        } catch (Exception $e) {
            $this->handleScheduleProcessingError($schedule, $e, $jobId);
        }
    }

    /**
     * Dispatcher le job de communication approprié
     */
    private function dispatchCommunicationJob(CommunicationSchedule $schedule): array
    {
        $options = [
            'priority' => $schedule->priority,
            'reference_type' => $schedule->reference_type,
            'reference_id' => $schedule->reference_id,
            'schedule_id' => $schedule->id // Ajouter l'ID de la planification
        ];

        switch ($schedule->channel) {
            case 'sms':
                SendSmsJob::dispatchTemplate(
                    $schedule->recipient,
                    $schedule->template_code,
                    $schedule->template_variables,
                    $options,
                    $schedule->created_by
                );
                return ['job_type' => 'SendSmsJob'];

            case 'email':
                SendEmailJob::dispatchTemplate(
                    $schedule->recipient,
                    $schedule->template_code,
                    $schedule->template_variables,
                    $options,
                    $schedule->created_by
                );
                return ['job_type' => 'SendEmailJob'];

            default:
                throw new Exception("Canal non supporté pour planification: {$schedule->channel}");
        }
    }

    /**
     * Gérer les erreurs de traitement d'un élément planifié
     */
    private function handleScheduleProcessingError(CommunicationSchedule $schedule, Exception $e, string $jobId): void
    {
        $errorMessage = $e->getMessage();

        // Si on a atteint le maximum de tentatives
        if ($schedule->attempts >= $schedule->max_attempts) {
            $schedule->update([
                'status' => 'failed',
                'error_message' => "Échec définitif après {$schedule->attempts} tentatives: {$errorMessage}"
            ]);

            $this->logError("Communication planifiée échouée définitivement", $e, [
                'schedule_id' => $schedule->id,
                'total_attempts' => $schedule->attempts
            ], $jobId);

            // Notification d'échec si configuré
            $this->notifyScheduleFailure($schedule, $e, $jobId);

        } else {
            // Programmer une nouvelle tentative
            $nextAttemptAt = $this->calculateNextAttempt($schedule);

            $schedule->update([
                'status' => 'pending',
                'scheduled_at' => $nextAttemptAt,
                'error_message' => "Tentative {$schedule->attempts}/{$schedule->max_attempts}: {$errorMessage}"
            ]);

            $this->logWarning("Communication planifiée en échec - nouvelle tentative programmée", [
                'schedule_id' => $schedule->id,
                'attempt' => $schedule->attempts,
                'max_attempts' => $schedule->max_attempts,
                'next_attempt_at' => $nextAttemptAt,
                'error' => $errorMessage
            ], $jobId);
        }
    }

    /**
     * Calculer la prochaine tentative
     */
    private function calculateNextAttempt(CommunicationSchedule $schedule): Carbon
    {
        // Délai progressif : 5min, 15min, 30min, 1h
        $delays = [300, 900, 1800, 3600]; // en secondes
        $delayIndex = min($schedule->attempts - 1, count($delays) - 1);
        $delay = $delays[$delayIndex];

        $nextAttempt = now()->addSeconds($delay);

        // Respecter les heures de travail si configuré
        if ($this->respectWorkingHours && !$this->isWithinWorkingHours($nextAttempt)) {
            $nextAttempt = $this->getNextWorkingHour($nextAttempt);
        }

        return $nextAttempt;
    }

    /**
     * Gérer les erreurs générales d'un élément planifié
     */
    private function handleScheduleError(CommunicationSchedule $schedule, Exception $e, string $jobId): void
    {
        $this->logError("Erreur lors du traitement d'une communication planifiée", $e, [
            'schedule_id' => $schedule->id,
            'channel' => $schedule->channel,
            'template_code' => $schedule->template_code
        ], $jobId);

        // Marquer l'erreur sans changer le statut (pour retry)
        $schedule->update([
            'error_message' => "Erreur système: " . $e->getMessage(),
            'processed_at' => now()
        ]);
    }

    /**
     * Nettoyer les anciennes communications planifiées
     */
    private function cleanupOldSchedules(string $jobId): int
    {
        $cleanupDays = $this->config['cleanup_days'] ?? 30;
        $cutoffDate = now()->subDays($cleanupDays);

        // Supprimer les communications envoyées ou échouées anciennes
        $deletedCount = CommunicationSchedule::whereIn('status', ['sent', 'failed', 'cancelled'])
            ->where('updated_at', '<', $cutoffDate)
            ->delete();

        if ($deletedCount > 0) {
            $this->logInfo("Nettoyage des anciennes communications planifiées", [
                'deleted_count' => $deletedCount,
                'cutoff_date' => $cutoffDate,
                'cleanup_days' => $cleanupDays
            ], $jobId);
        }

        return $deletedCount;
    }

    /**
     * Mettre à jour les métriques de performance
     */
    private function updateMetrics(int $processedCount, int $cleanedCount, string $jobId): void
    {
        $metrics = [
            'last_run' => now()->toISOString(),
            'processed_count' => $processedCount,
            'cleaned_count' => $cleanedCount,
            'job_id' => $jobId
        ];

        // Stocker les métriques dans le cache (préfixées par tenant)
        Cache::put("communication_scheduler_metrics.{$this->tenantSlug}", $metrics, 3600);

        // Mettre à jour les compteurs globaux (préfixés par tenant)
        if ($processedCount > 0) {
            Cache::increment("communication_scheduler_total_processed.{$this->tenantSlug}", $processedCount);
        }
        if ($cleanedCount > 0) {
            Cache::increment("communication_scheduler_total_cleaned.{$this->tenantSlug}", $cleanedCount);
        }

        $this->logInfo("Métriques mises à jour", $metrics, $jobId);
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion des heures de travail
    |--------------------------------------------------------------------------
    */

    /**
     * Vérifier si on est dans les heures de travail
     */
    private function isWithinWorkingHours(?Carbon $dateTime = null): bool
    {
        if (!$this->respectWorkingHours) {
            return true;
        }

        $workingHours = $this->config['working_hours'] ?? [];
        if (!($workingHours['enabled'] ?? false)) {
            return true;
        }

        $dateTime = $dateTime ?? now();
        $workingDays = $this->config['working_days'] ?? [1, 2, 3, 4, 5]; // Lundi à vendredi

        // Vérifier le jour de la semaine (1 = lundi, 7 = dimanche)
        if (!in_array($dateTime->dayOfWeek, $workingDays)) {
            return false;
        }

        // Vérifier l'heure
        $start = Carbon::parse($workingHours['start'] ?? '08:00');
        $end = Carbon::parse($workingHours['end'] ?? '18:00');
        
        $timeOnly = $dateTime->format('H:i');
        return $timeOnly >= $start->format('H:i') && $timeOnly <= $end->format('H:i');
    }

    /**
     * Obtenir la prochaine heure de travail
     */
    private function getNextWorkingHour(Carbon $dateTime): Carbon
    {
        $workingHours = $this->config['working_hours'] ?? [];
        $workingDays = $this->config['working_days'] ?? [1, 2, 3, 4, 5];
        $startTime = $workingHours['start'] ?? '08:00';

        $nextWorkingDay = $dateTime->copy();

        // Trouver le prochain jour ouvrable
        do {
            $nextWorkingDay->addDay();
        } while (!in_array($nextWorkingDay->dayOfWeek, $workingDays));

        // Définir l'heure de début
        $startTimeParts = explode(':', $startTime);
        $nextWorkingDay->setTime($startTimeParts[0], $startTimeParts[1] ?? 0);

        return $nextWorkingDay;
    }

    /*
    |--------------------------------------------------------------------------
    | Notifications et alertes
    |--------------------------------------------------------------------------
    */

    /**
     * Notifier l'échec définitif d'une communication planifiée
     */
    private function notifyScheduleFailure(CommunicationSchedule $schedule, Exception $e, string $jobId): void
    {
        $notificationConfig = $this->config['failure_notifications'] ?? [];
        
        if (!($notificationConfig['enabled'] ?? false)) {
            return;
        }

        $notificationData = [
            'schedule_id' => $schedule->id,
            'channel' => $schedule->channel,
            'recipient' => $this->maskRecipient($schedule->channel, $schedule->recipient),
            'template_code' => $schedule->template_code,
            'reference_type' => $schedule->reference_type,
            'reference_id' => $schedule->reference_id,
            'total_attempts' => $schedule->attempts,
            'error' => $e->getMessage(),
            'failed_at' => now()->toISOString(),
            'created_by' => $schedule->created_by,
            'job_id' => $jobId
        ];

        // Log critique
        Log::critical("Communication planifiée échouée définitivement", $notificationData);

        // Ici vous pourriez envoyer une notification à l'admin
        // par exemple via email ou Slack
        if ($adminEmail = $notificationConfig['admin_email'] ?? null) {
            try {
                SendEmailJob::dispatchEmail(
                    $adminEmail,
                    'Échec communication planifiée - ' . $schedule->template_code,
                    "Une communication planifiée a échoué définitivement.\n\n" .
                    "Détails:\n" .
                    "- ID: {$schedule->id}\n" .
                    "- Canal: {$schedule->channel}\n" .
                    "- Template: {$schedule->template_code}\n" .
                    "- Destinataire: " . $this->maskRecipient($schedule->channel, $schedule->recipient) . "\n" .
                    "- Erreur: {$e->getMessage()}\n" .
                    "- Tentatives: {$schedule->attempts}\n" .
                    "- Job ID: {$jobId}\n\n" .
                    "Veuillez vérifier la configuration et relancer manuellement si nécessaire.",
                    ['priority' => 'high']
                );
            } catch (Exception $notificationException) {
                Log::error("Impossible d'envoyer la notification d'échec", [
                    'notification_error' => $notificationException->getMessage(),
                    'original_schedule_id' => $schedule->id,
                    'job_id' => $jobId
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
    private function logJobStart(string $jobId): void
    {
        Log::channel('communication')->info("ProcessScheduledJob started", [
            'job_id' => $jobId,
            'batch_size' => $this->batchSize,
            'max_processing_time' => $this->maxProcessingTime,
            'respect_working_hours' => $this->respectWorkingHours,
            'is_working_hours' => $this->isWithinWorkingHours(),
            'current_time' => now()->toISOString(),
            'config' => [
                'enabled' => $this->config['enabled'] ?? true,
                'cleanup_days' => $this->config['cleanup_days'] ?? 30
            ]
        ]);
    }

    /**
     * Log du succès du job
     */
    private function logJobSuccess(array $data, string $jobId): void
    {
        Log::channel('communication')->info("ProcessScheduledJob completed successfully", array_merge([
            'job_id' => $jobId,
            'completed_at' => now()->toISOString()
        ], $data));
    }

    /**
     * Log des erreurs du job
     */
    private function logJobError(Exception $e, string $jobId): void
    {
        Log::channel('communication')->error("ProcessScheduledJob failed", [
            'job_id' => $jobId,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'failed_at' => now()->toISOString(),
            'trace' => $e->getTraceAsString()
        ]);
    }

    /**
     * Log d'informations générales
     */
    private function logInfo(string $message, array $context = [], string $jobId = null): void
    {
        Log::channel('communication')->info("ProcessScheduledJob - {$message}", array_merge([
            'job_id' => $jobId,
            'timestamp' => now()->toISOString()
        ], $context));
    }

    /**
     * Log d'avertissements
     */
    private function logWarning(string $message, array $context = [], string $jobId = null): void
    {
        Log::channel('communication')->warning("ProcessScheduledJob - {$message}", array_merge([
            'job_id' => $jobId,
            'timestamp' => now()->toISOString()
        ], $context));
    }

    /**
     * Log d'erreurs spécifiques
     */
    private function logError(string $message, Exception $e, array $context = [], string $jobId = null): void
    {
        Log::channel('communication')->error("ProcessScheduledJob - {$message}", array_merge([
            'job_id' => $jobId,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'timestamp' => now()->toISOString()
        ], $context));
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes statiques et dispatch
    |--------------------------------------------------------------------------
    */

    /**
     * Dispatcher le job avec options par défaut.
     *
     * @param string $tenantSlug  Slug du tenant à traiter (obligatoire)
     * @param array  $options     Options supplémentaires
     */
    public static function dispatchNow(string $tenantSlug, array $options = []): void
    {
        $job = new self($options);
        $job->tenantSlug = $tenantSlug;
        dispatch($job);
    }

    /**
     * Programmer l'exécution du job avec délai.
     *
     * @param string $tenantSlug  Slug du tenant à traiter (obligatoire)
     */
    public static function scheduleNextRun(string $tenantSlug): void
    {
        $scheduleConfig = config('communication.scheduling', []);
        $interval = $scheduleConfig['check_interval'] ?? 60; // Toutes les minutes par défaut

        $job = new self();
        $job->tenantSlug = $tenantSlug;
        dispatch($job->delay(now()->addSeconds($interval)));
    }

    /**
     * Obtenir les statistiques des communications planifiées
     */
    public static function getSchedulingStatistics(string $tenantSlug): array
    {
        try {
            $stats = [
                'pending' => CommunicationSchedule::where('status', 'pending')->count(),
                'processing' => CommunicationSchedule::where('status', 'processing')->count(),
                'sent' => CommunicationSchedule::where('status', 'sent')
                    ->where('updated_at', '>=', now()->subDay())
                    ->count(),
                'failed' => CommunicationSchedule::where('status', 'failed')
                    ->where('updated_at', '>=', now()->subDay())
                    ->count(),
                'overdue' => CommunicationSchedule::where('status', 'pending')
                    ->where('scheduled_at', '<', now()->subHour())
                    ->count(),
                'next_5_minutes' => CommunicationSchedule::where('status', 'pending')
                    ->whereBetween('scheduled_at', [now(), now()->addMinutes(5)])
                    ->count()
            ];

            $stats['total_active'] = $stats['pending'] + $stats['processing'];
            $stats['success_rate_24h'] = ($stats['sent'] + $stats['failed']) > 0 
                ? round(($stats['sent'] / ($stats['sent'] + $stats['failed'])) * 100, 2)
                : 0;

            // Ajouter les métriques du cache (préfixées par tenant)
            $metrics = Cache::get("communication_scheduler_metrics.{$tenantSlug}", []);
            $stats['last_run'] = $metrics['last_run'] ?? null;
            $stats['total_processed'] = Cache::get("communication_scheduler_total_processed.{$tenantSlug}", 0);
            $stats['total_cleaned'] = Cache::get("communication_scheduler_total_cleaned.{$tenantSlug}", 0);

            return [
                'success' => true,
                'data' => $stats,
                'generated_at' => now()->toISOString()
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
     * Nettoyer manuellement les anciennes entrées
     */
    public static function cleanupOldSchedulesManually(int $days = 30): array
    {
        try {
            $cutoffDate = now()->subDays($days);
            
            $deletedCount = CommunicationSchedule::whereIn('status', ['sent', 'failed', 'cancelled'])
                ->where('updated_at', '<', $cutoffDate)
                ->delete();

            Log::info("Nettoyage manuel des communications planifiées", [
                'deleted_count' => $deletedCount,
                'cutoff_date' => $cutoffDate,
                'days' => $days
            ]);

            return [
                'success' => true,
                'data' => [
                    'deleted_count' => $deletedCount,
                    'cutoff_date' => $cutoffDate,
                    'days' => $days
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

    /**
     * Obtenir l'état du système de planification
     */
    public static function getSystemStatus(string $tenantSlug): array
    {
        try {
            $lockKey = "communication_scheduler_lock.{$tenantSlug}";
            $isLocked = Cache::has($lockKey);
            $lockValue = Cache::get($lockKey);

            $config = config('communication.scheduling', []);
            $workingHours = $config['working_hours'] ?? [];
            $isWorkingHours = true;

            if ($workingHours['enabled'] ?? false) {
                $now = now();
                $workingDays = $config['working_days'] ?? [1, 2, 3, 4, 5];
                $start = Carbon::parse($workingHours['start'] ?? '08:00');
                $end = Carbon::parse($workingHours['end'] ?? '18:00');
                
                $isWorkingHours = in_array($now->dayOfWeek, $workingDays) &&
                    $now->format('H:i') >= $start->format('H:i') &&
                    $now->format('H:i') <= $end->format('H:i');
            }

            return [
                'success' => true,
                'data' => [
                    'enabled' => $config['enabled'] ?? true,
                    'is_locked' => $isLocked,
                    'lock_holder' => $lockValue,
                    'is_working_hours' => $isWorkingHours,
                    'working_hours_config' => $workingHours,
                    'check_interval' => $config['check_interval'] ?? 60,
                    'batch_size' => $config['batch_size'] ?? 100,
                    'last_metrics' => Cache::get("communication_scheduler_metrics.{$tenantSlug}", []),
                    'current_time' => now()->toISOString()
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

    /**
     * Forcer le déverrouillage du système
     */
    public static function forceUnlock(string $tenantSlug): array
    {
        try {
            $lockKey = "communication_scheduler_lock.{$tenantSlug}";
            $wasLocked = Cache::has($lockKey);
            $lockValue = Cache::get($lockKey);

            Cache::forget($lockKey);

            return [
                'success' => true,
                'data' => [
                    'was_locked' => $wasLocked,
                    'previous_lock_holder' => $lockValue,
                    'unlocked_at' => now()->toISOString()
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