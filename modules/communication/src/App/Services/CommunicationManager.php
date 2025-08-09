<?php

namespace Asnec\Communication\App\Services;

use Asnec\Communication\App\Services\Providers\Interfaces\CommunicationManagerInterface;
use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Communication\App\Models\CommunicationSchedule;
use Asnec\Communication\App\Models\CommunicationCampaign;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Exception;

class CommunicationManager implements CommunicationManagerInterface
{
    protected SmsManager $smsManager;
    protected EmailManager $emailManager;
    protected TemplateService $templateService;
    protected array $config;
    protected array $supportedChannels = ['sms', 'email'];

    public function __construct(
        SmsManager $smsManager,
        EmailManager $emailManager,
        TemplateService $templateService
    ) {
        $this->smsManager = $smsManager;
        $this->emailManager = $emailManager;
        $this->templateService = $templateService;
        $this->config = config('communication', []);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes principales d'envoi
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer une communication simple
     */
    public function send(string $channel, string $recipient, string $message, array $options = []): array
    {
        try {
            $this->validateChannel($channel);
            $this->validateRecipient($channel, $recipient);

            $this->logAttempt('send', [
                'channel' => $channel,
                'recipient' => $this->maskRecipient($channel, $recipient),
                'message_length' => strlen($message),
                'options' => array_keys($options)
            ]);

            // Envoi via le manager approprié
            $result = $this->sendViaChannel($channel, $recipient, $message, $options);

            // Enregistrement dans la base de données
            if ($result['success']) {
                $logId = $this->saveCommunicationLog($channel, $recipient, $message, $result, $options);
                $result['data']['log_id'] = $logId;
            }

            // Enrichissement du résultat
            $enrichedResult = $this->enrichResult($result, [
                'manager' => 'CommunicationManager',
                'channel' => $channel,
                'recipient' => $recipient,
                'sent_at' => now()->toISOString()
            ]);

            $this->logResult('send', $enrichedResult);

            return $enrichedResult;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager',
                'channel' => $channel ?? null,
                'recipient' => isset($recipient) ? $this->maskRecipient($channel ?? '', $recipient) : null
            ];

            $this->logError('send', $e, [
                'channel' => $channel ?? null,
                'recipient' => isset($recipient) ? $this->maskRecipient($channel ?? '', $recipient) : null
            ]);

            return $error;
        }
    }

    /**
     * Envoyer depuis un template
     */
    public function sendFromTemplate(string $channel, string $recipient, string $templateCode, array $variables = [], array $options = []): array
    {
        try {
            $this->validateChannel($channel);
            $this->validateRecipient($channel, $recipient);

            // Vérifier que le template existe
            if (!$this->templateService->exists($templateCode)) {
                throw new Exception("Template '{$templateCode}' introuvable");
            }

            $this->logAttempt('sendFromTemplate', [
                'channel' => $channel,
                'recipient' => $this->maskRecipient($channel, $recipient),
                'template_code' => $templateCode,
                'variables_count' => count($variables)
            ]);

            // Envoi via le manager approprié avec template
            $result = $this->sendFromTemplateViaChannel($channel, $recipient, $templateCode, $variables, $options);

            // Enregistrement dans la base de données avec métadonnées template
            if ($result['success']) {
                $logId = $this->saveCommunicationLog($channel, $recipient, null, $result, $options, $templateCode, $variables);
                $result['data']['log_id'] = $logId;
            }

            $enrichedResult = $this->enrichResult($result, [
                'manager' => 'CommunicationManager',
                'channel' => $channel,
                'template_code' => $templateCode,
                'sent_at' => now()->toISOString()
            ]);

            $this->logResult('sendFromTemplate', $enrichedResult);

            return $enrichedResult;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager',
                'template_code' => $templateCode ?? null
            ];

            $this->logError('sendFromTemplate', $e, [
                'channel' => $channel ?? null,
                'template_code' => $templateCode ?? null
            ]);

            return $error;
        }
    }

    /**
     * Programmer une communication
     */
    public function schedule(string $channel, string $recipient, string $templateCode, array $variables, Carbon $scheduledAt, array $options = []): array
    {
        try {
            $this->validateChannel($channel);
            $this->validateRecipient($channel, $recipient);
            $this->validateScheduleTime($scheduledAt);

            // Vérifier que le template existe
            if (!$this->templateService->exists($templateCode)) {
                throw new Exception("Template '{$templateCode}' introuvable");
            }

            $this->logAttempt('schedule', [
                'channel' => $channel,
                'recipient' => $this->maskRecipient($channel, $recipient),
                'template_code' => $templateCode,
                'scheduled_at' => $scheduledAt->toISOString(),
                'variables_count' => count($variables)
            ]);

            // Générer un aperçu du message
            $messagePreview = $this->templateService->render($templateCode, $variables);

            // Créer l'enregistrement de planification
            $schedule = CommunicationSchedule::create([
                'channel' => $channel,
                'recipient' => $recipient,
                'template_code' => $templateCode,
                'template_variables' => $variables,
                'scheduled_at' => $scheduledAt,
                'status' => 'pending',
                'priority' => $options['priority'] ?? 'normal',
                'message_preview' => substr($messagePreview, 0, 500), // Limite pour la preview
                'reference_type' => $options['reference_type'] ?? null,
                'reference_id' => $options['reference_id'] ?? null,
                'max_attempts' => $options['max_attempts'] ?? 3,
                'created_by' => Auth::id()
            ]);

            $result = [
                'success' => true,
                'data' => [
                    'schedule_id' => $schedule->id,
                    'channel' => $channel,
                    'recipient' => $recipient,
                    'template_code' => $templateCode,
                    'scheduled_at' => $scheduledAt->toISOString(),
                    'status' => 'pending',
                    'priority' => $schedule->priority,
                    'message_preview' => $schedule->message_preview
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

            $this->logResult('schedule', $result);

            return $result;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager'
            ];

            $this->logError('schedule', $e, [
                'channel' => $channel ?? null,
                'template_code' => $templateCode ?? null,
                'scheduled_at' => isset($scheduledAt) ? $scheduledAt->toISOString() : null
            ]);

            return $error;
        }
    }

    /**
     * Annuler une communication programmée
     */
    public function cancelScheduled(int $scheduleId): array
    {
        try {
            $schedule = CommunicationSchedule::findOrFail($scheduleId);

            if ($schedule->status !== 'pending') {
                throw new Exception("Impossible d'annuler: communication déjà " . $schedule->status);
            }

            $schedule->update([
                'status' => 'cancelled',
                'updated_by' => Auth::id()
            ]);

            $result = [
                'success' => true,
                'data' => [
                    'schedule_id' => $scheduleId,
                    'status' => 'cancelled',
                    'cancelled_at' => now()->toISOString()
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

            $this->logResult('cancelScheduled', $result);

            return $result;

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager',
                'schedule_id' => $scheduleId
            ];
        }
    }

    /**
     * Créer une campagne
     */
    public function createCampaign(string $name, string $channel, array $recipients, string $templateCode, array $variables = [], array $options = []): array
    {
        try {
            $this->validateChannel($channel);
            $this->validateCampaignData($name, $recipients, $templateCode);

            $this->logAttempt('createCampaign', [
                'name' => $name,
                'channel' => $channel,
                'recipients_count' => count($recipients),
                'template_code' => $templateCode
            ]);

            // Validation des destinataires
            $validRecipients = $this->validateRecipientsForChannel($channel, $recipients);

            // Calcul du coût estimé
            $estimatedCost = $this->calculateEstimatedCost($channel, count($validRecipients));

            // Déterminer si une approbation est requise
            $requiresApproval = $this->shouldRequireApproval($channel, count($validRecipients), $options);

            // Créer la campagne
            $campaign = CommunicationCampaign::create([
                'name' => $name,
                'description' => $options['description'] ?? null,
                'channel' => $channel,
                'template_code' => $templateCode,
                'template_variables' => $variables,
                'recipients' => $validRecipients,
                'total_recipients' => count($validRecipients),
                'status' => $requiresApproval ? 'draft' : 'scheduled',
                'scheduled_at' => isset($options['scheduled_at']) ? Carbon::parse($options['scheduled_at']) : null,
                'batch_size' => $options['batch_size'] ?? $this->getDefaultBatchSize($channel),
                'delay_between_batches' => $options['delay_between_batches'] ?? $this->getDefaultBatchDelay($channel),
                'estimated_cost' => $estimatedCost,
                'requires_approval' => $requiresApproval,
                'created_by' => Auth::id()
            ]);

            $result = [
                'success' => true,
                'data' => [
                    'campaign_id' => $campaign->id,
                    'name' => $name,
                    'channel' => $channel,
                    'total_recipients' => count($validRecipients),
                    'valid_recipients' => count($validRecipients),
                    'invalid_recipients' => count($recipients) - count($validRecipients),
                    'status' => $campaign->status,
                    'requires_approval' => $requiresApproval,
                    'estimated_cost' => $estimatedCost,
                    'template_code' => $templateCode,
                    'created_at' => $campaign->created_at->toISOString()
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

            $this->logResult('createCampaign', $result);

            return $result;

        } catch (Exception $e) {
            $error = [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager'
            ];

            $this->logError('createCampaign', $e, [
                'name' => $name ?? null,
                'channel' => $channel ?? null,
                'recipients_count' => isset($recipients) ? count($recipients) : null
            ]);

            return $error;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de statut et information
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir les statistiques générales
     */
    public function getStatistics(array $filters = []): array
    {
        try {
            $query = CommunicationLog::query();

            // Appliquer les filtres
            if (isset($filters['period'])) {
                $this->applyPeriodFilter($query, $filters['period']);
            }

            if (isset($filters['channel'])) {
                $query->where('channel', $filters['channel']);
            }

            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }

            // Statistiques globales
            $totalCommunications = $query->count();
            $successfulCommunications = (clone $query)->where('status', 'delivered')->count();
            $failedCommunications = (clone $query)->where('status', 'failed')->count();
            $sentCommunications = (clone $query)->where('status', 'sent')->count();

            // Statistiques par canal
            $channelStats = CommunicationLog::selectRaw('channel, status, COUNT(*) as count')
                ->when(isset($filters['period']), function($q) use ($filters) {
                    $this->applyPeriodFilter($q, $filters['period']);
                })
                ->groupBy(['channel', 'status'])
                ->get()
                ->groupBy('channel')
                ->map(function ($channelGroup) {
                    $stats = ['total' => 0, 'delivered' => 0, 'failed' => 0, 'sent' => 0, 'pending' => 0];
                    foreach ($channelGroup as $stat) {
                        $stats['total'] += $stat->count;
                        $stats[$stat->status] = $stat->count;
                    }
                    $stats['success_rate'] = $stats['total'] > 0 ? round((($stats['delivered'] + $stats['sent']) / $stats['total']) * 100, 2) : 0;
                    return $stats;
                });

            // Coût total
            $totalCost = $query->sum('cost');

            // Templates les plus utilisés
            $topTemplates = (clone $query)
                ->selectRaw('template_code, COUNT(*) as usage_count')
                ->whereNotNull('template_code')
                ->groupBy('template_code')
                ->orderByDesc('usage_count')
                ->limit(10)
                ->get();

            $result = [
                'success' => true,
                'data' => [
                    'overview' => [
                        'total_communications' => $totalCommunications,
                        'successful_communications' => $successfulCommunications + $sentCommunications,
                        'failed_communications' => $failedCommunications,
                        'success_rate' => $totalCommunications > 0 ? round((($successfulCommunications + $sentCommunications) / $totalCommunications) * 100, 2) : 0,
                        'total_cost' => round($totalCost, 2)
                    ],
                    'by_channel' => $channelStats,
                    'top_templates' => $topTemplates,
                    'period' => $filters['period'] ?? 'all_time',
                    'generated_at' => now()->toISOString()
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

            return $result;

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager'
            ];
        }
    }

    /**
     * Vérifier le statut d'une communication
     */
    public function checkStatus(int $logId): array
    {
        try {
            $log = CommunicationLog::findOrFail($logId);

            // Si on a un external_id, vérifier le statut auprès du provider
            if ($log->external_id && $log->status === 'sent') {
                $updatedStatus = $this->checkProviderStatus($log->channel, $log->external_id, $log->provider);

                if ($updatedStatus['success'] && isset($updatedStatus['data']['status'])) {
                    $newStatus = $this->mapProviderStatus($updatedStatus['data']['status']);

                    if ($newStatus !== $log->status) {
                        $log->update([
                            'status' => $newStatus,
                            'delivered_at' => $newStatus === 'delivered' ? now() : null,
                            'failed_at' => $newStatus === 'failed' ? now() : null
                        ]);
                    }
                }
            }

            return [
                'success' => true,
                'data' => [
                    'log_id' => $log->id,
                    'channel' => $log->channel,
                    'provider' => $log->provider,
                    'status' => $log->status,
                    'recipient' => $this->maskRecipient($log->channel, $log->recipient),
                    'template_code' => $log->template_code,
                    'sent_at' => $log->sent_at?->toISOString(),
                    'delivered_at' => $log->delivered_at?->toISOString(),
                    'failed_at' => $log->failed_at?->toISOString(),
                    'cost' => $log->cost,
                    'error_message' => $log->error_message,
                    'external_id' => $log->external_id
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager',
                'log_id' => $logId
            ];
        }
    }

    /**
     * Obtenir les providers disponibles pour un canal
     */
    public function getAvailableProviders(string $channel): array
    {
        try {
            $this->validateChannel($channel);

            $providers = match ($channel) {
                'sms' => $this->smsManager->getAvailableProviders(),
                'email' => $this->emailManager->getAvailableProviders(),
                default => throw new Exception("Canal non supporté: {$channel}")
            };

            return [
                'success' => true,
                'data' => [
                    'channel' => $channel,
                    'providers' => $providers['data'],
                    'total_providers' => count($providers['data'])
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager',
                'channel' => $channel
            ];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes d'envoi par canal
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer via le canal approprié
     */
    private function sendViaChannel(string $channel, string $recipient, string $message, array $options): array
    {
        try {
            return match ($channel) {
                'sms' => $this->smsManager->send($recipient, $message, $options),
                'email' => $this->emailManager->send($recipient, $options['subject'] ?? 'Notification de l\'hôpital', $message, $options),
                default => throw new Exception("Canal non supporté: {$channel}")
            };
        } catch (Exception $e) {
            throw new Exception("Erreur envoi via {$channel}: " . $e->getMessage());
        }
    }

    /**
     * Envoyer depuis un template via le canal approprié
     */
    private function sendFromTemplateViaChannel(string $channel, string $recipient, string $templateCode, array $variables, array $options): array
    {
        return match ($channel) {
            'sms' => $this->smsManager->sendFromTemplate($recipient, $templateCode, $variables, $options),
            'email' => $this->emailManager->sendFromTemplate($recipient, $templateCode, $variables, $options),
            default => throw new Exception("Canal non supporté: {$channel}")
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de validation
    |--------------------------------------------------------------------------
    */

    /**
     * Valider le canal de communication
     */
    private function validateChannel(string $channel): void
    {
        if (!in_array($channel, $this->supportedChannels)) {
            throw new Exception("Canal non supporté: {$channel}. Canaux supportés: " . implode(', ', $this->supportedChannels));
        }

        // Vérifier que le canal est activé
        $channelConfig = $this->config['channels'][$channel] ?? [];
        if (!($channelConfig['enabled'] ?? false)) {
            throw new Exception("Canal {$channel} désactivé dans la configuration");
        }
    }

    /**
     * Valider un destinataire pour un canal
     */
    private function validateRecipient(string $channel, string $recipient): void
    {
        switch ($channel) {
            case 'sms':
                if (!$this->smsManager->getProvider()->validatePhone($recipient)) {
                    throw new Exception("Numéro de téléphone invalide: {$recipient}");
                }
                break;
            case 'email':
                if (!$this->emailManager->getProvider()->validateEmail($recipient)) {
                    throw new Exception("Adresse email invalide: {$recipient}");
                }
                break;
        }
    }

    /**
     * Valider l'heure de planification
     */
    private function validateScheduleTime(Carbon $scheduledAt): void
    {
        if ($scheduledAt->isPast()) {
            throw new Exception("Impossible de programmer dans le passé");
        }

        if ($scheduledAt->diffInMonths(now()) > 6) {
            throw new Exception("Impossible de programmer plus de 6 mois à l'avance");
        }

        // Vérifier les heures de travail si configuré
        $workingHours = $this->config['scheduling']['working_hours'] ?? [];
        if (($workingHours['enabled'] ?? false) && !$this->isWithinWorkingHours($scheduledAt)) {
            $start = $workingHours['start'] ?? '08:00';
            $end = $workingHours['end'] ?? '18:00';
            throw new Exception("L'envoi doit être programmé pendant les heures de travail ({$start} - {$end})");
        }
    }

    /**
     * Valider les données de campagne
     */
    private function validateCampaignData(string $name, array $recipients, string $templateCode): void
    {
        if (empty(trim($name))) {
            throw new Exception("Nom de campagne requis");
        }

        if (empty($recipients)) {
            throw new Exception("Liste de destinataires vide");
        }

        if (!$this->templateService->exists($templateCode)) {
            throw new Exception("Template '{$templateCode}' introuvable");
        }

        $maxRecipients = $this->config['campaigns']['max_recipients'] ?? 10000;
        if (count($recipients) > $maxRecipients) {
            throw new Exception("Trop de destinataires (max {$maxRecipients})");
        }
    }

    /**
     * Valider les destinataires pour un canal
     */
    private function validateRecipientsForChannel(string $channel, array $recipients): array
    {
        $validRecipients = [];

        foreach ($recipients as $recipient) {
            try {
                $this->validateRecipient($channel, $recipient);
                $validRecipients[] = $recipient;
            } catch (Exception $e) {
                Log::warning("Destinataire invalide ignoré", [
                    'channel' => $channel,
                    'recipient' => $this->maskRecipient($channel, $recipient),
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $validRecipients;
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes utilitaires
    |--------------------------------------------------------------------------
    */

    /**
     * Enregistrer une communication dans la base de données
     */
    private function saveCommunicationLog(string $channel, string $recipient, ?string $message, array $result, array $options, ?string $templateCode = null, ?array $templateVariables = null): int
    {
        $data = $result['data'] ?? [];

        // Générer le message final si templateCode fourni
        $finalMessage = $message;
        if (!$finalMessage && $templateCode && $templateVariables) {
            try {
                $finalMessage = $this->templateService->render($templateCode, $templateVariables);
            } catch (Exception $e) {
                $finalMessage = "Erreur rendu template: " . $e->getMessage();
            }
        }

        $log = CommunicationLog::create([
            'channel' => $channel,
            'provider' => $data['provider'] ?? 'unknown',
            'recipient' => $recipient,
            'message' => $finalMessage ?? $data['message'] ?? '',
            'template_code' => $templateCode,
            'template_variables' => $templateVariables,
            'status' => $result['success'] ? 'sent' : 'failed',
            'external_id' => $data['message_id'] ?? null,
            'provider_response' => $data,
            'error_message' => $result['error'] ?? null,
            'sent_at' => $result['success'] ? now() : null,
            'failed_at' => !$result['success'] ? now() : null,
            'cost' => $data['cost'] ?? $this->estimateMessageCost($channel),
            'campaign_id' => $options['campaign_id'] ?? null,
            'created_by' => Auth::id()
        ]);

        return $log->id;
    }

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

    /**
     * Enrichir le résultat avec des métadonnées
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
     * Calculer le coût estimé d'une campagne
     */
    private function calculateEstimatedCost(string $channel, int $recipientCount): float
    {
        $costPerMessage = match ($channel) {
            'sms' => 25, // 25 FCFA par SMS
            'email' => 0, // Gratuit via SMTP
            default => 0
        };

        return $recipientCount * $costPerMessage;
    }

    /**
     * Estimer le coût d'un message
     */
    private function estimateMessageCost(string $channel): float
    {
        return match ($channel) {
            'sms' => 25, // 25 FCFA
            'email' => 0,
            default => 0
        };
    }

    /**
     * Déterminer si une approbation est requise
     */
    private function shouldRequireApproval(string $channel, int $recipientCount, array $options): bool
    {
        // Forcer l'approbation si demandé
        if ($options['require_approval'] ?? false) {
            return true;
        }

        // Approbation automatique selon la config
        $campaignConfig = $this->config['campaigns'] ?? [];
        if (!($campaignConfig['require_approval'] ?? true)) {
            return false;
        }

        // Seuil d'approbation
        $threshold = $campaignConfig['approval_threshold'] ?? 100;
        return $recipientCount >= $threshold;
    }

    /**
     * Obtenir la taille de lot par défaut pour un canal
     */
    private function getDefaultBatchSize(string $channel): int
    {
        return match ($channel) {
            'sms' => 50,
            'email' => 25,
            default => 25
        };
    }

    /**
     * Obtenir le délai entre lots par défaut
     */
    private function getDefaultBatchDelay(string $channel): int
    {
        return match ($channel) {
            'sms' => 30, // 30 secondes
            'email' => 60, // 1 minute
            default => 30
        };
    }

    /**
     * Vérifier si l'heure est dans les heures de travail
     */
    private function isWithinWorkingHours(Carbon $dateTime): bool
    {
        $workingHours = $this->config['scheduling']['working_hours'] ?? [];
        $workingDays = $this->config['scheduling']['working_days'] ?? [1, 2, 3, 4, 5];

        // Vérifier le jour de la semaine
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
     * Vérifier le statut auprès du provider
     */
    private function checkProviderStatus(string $channel, string $externalId, string $provider): array
    {
        try {
            return match ($channel) {
                'sms' => $this->smsManager->checkStatus($externalId, $provider),
                'email' => $this->emailManager->checkStatus($externalId, $provider),
                default => ['success' => false, 'error' => 'Canal non supporté']
            };
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Mapper le statut du provider vers le statut interne
     */
    private function mapProviderStatus(string $providerStatus): string
    {
        $statusMap = [
            'delivered' => 'delivered',
            'dlv' => 'delivered',
            'sent' => 'sent',
            'failed' => 'failed',
            'pending' => 'sent',
            'accepted' => 'sent'
        ];

        return $statusMap[strtolower($providerStatus)] ?? 'sent';
    }

    /**
     * Appliquer un filtre de période à une requête
     */
    private function applyPeriodFilter($query, string $period): void
    {
        $now = now();

        switch ($period) {
            case 'today':
                $query->whereDate('created_at', $now->toDateString());
                break;
            case 'yesterday':
                $query->whereDate('created_at', $now->subDay()->toDateString());
                break;
            case 'this_week':
                $query->whereBetween('created_at', [$now->startOfWeek(), $now->endOfWeek()]);
                break;
            case 'last_week':
                $startOfLastWeek = $now->subWeek()->startOfWeek();
                $endOfLastWeek = $now->subWeek()->endOfWeek();
                $query->whereBetween('created_at', [$startOfLastWeek, $endOfLastWeek]);
                break;
            case 'this_month':
                $query->whereMonth('created_at', $now->month)
                    ->whereYear('created_at', $now->year);
                break;
            case 'last_month':
                $lastMonth = $now->subMonth();
                $query->whereMonth('created_at', $lastMonth->month)
                    ->whereYear('created_at', $lastMonth->year);
                break;
            case 'last_30_days':
                $query->where('created_at', '>=', $now->subDays(30));
                break;
            case 'last_90_days':
                $query->where('created_at', '>=', $now->subDays(90));
                break;
        }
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
        Log::channel('asnec-health')->info("CommunicationManager - {$action} attempt", [
            'manager' => 'CommunicationManager',
            'action' => $action,
            'data' => $data,
            'user_id' => Auth::id(),
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log des résultats
     */
    private function logResult(string $action, array $result): void
    {
        $level = $result['success'] ? 'info' : 'warning';

        Log::channel('asnec-health')->{$level}("CommunicationManager - {$action} result", [
            'manager' => 'CommunicationManager',
            'action' => $action,
            'success' => $result['success'],
            'error' => $result['error'] ?? null,
            'user_id' => Auth::id(),
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Log des erreurs
     */
    private function logError(string $action, Exception $e, array $context = []): void
    {
        Log::channel('asnec-health')->error("CommunicationManager - {$action} error", [
            'manager' => 'CommunicationManager',
            'action' => $action,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'context' => $context,
            'user_id' => Auth::id(),
            'timestamp' => now()->toISOString()
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de diagnostic et monitoring
    |--------------------------------------------------------------------------
    */

    /**
     * Diagnostic complet du système de communication
     */
    public function getDiagnostics(): array
    {
        $diagnostics = [
            'manager' => 'CommunicationManager',
            'status' => 'operational',
            'channels' => [],
            'services' => [],
            'database' => [],
            'config' => [
                'channels_enabled' => array_keys(array_filter($this->config['channels'] ?? [], fn($c) => $c['enabled'] ?? false)),
                'queue_enabled' => $this->config['queue']['enabled'] ?? false,
                'rate_limiting_enabled' => $this->config['rate_limiting']['enabled'] ?? false,
                'campaigns_enabled' => $this->config['campaigns']['enabled'] ?? false
            ],
            'generated_at' => now()->toISOString()
        ];

        // Diagnostics des canaux
        foreach (['sms', 'email'] as $channel) {
            if (($this->config['channels'][$channel]['enabled'] ?? false)) {
                try {
                    $channelDiagnostics = match ($channel) {
                        'sms' => $this->smsManager->getDiagnostics(),
                        'email' => $this->emailManager->getDiagnostics()
                    };

                    $diagnostics['channels'][$channel] = $channelDiagnostics['data'] ?? $channelDiagnostics;

                } catch (Exception $e) {
                    $diagnostics['channels'][$channel] = [
                        'status' => 'error',
                        'error' => $e->getMessage()
                    ];
                }
            } else {
                $diagnostics['channels'][$channel] = [
                    'status' => 'disabled',
                    'note' => 'Canal désactivé dans la configuration'
                ];
            }
        }

        // Diagnostics du service de templates
        try {
            $templateDiagnostics = $this->templateService->getDiagnostics();
            $diagnostics['services']['templates'] = $templateDiagnostics;
        } catch (Exception $e) {
            $diagnostics['services']['templates'] = [
                'status' => 'error',
                'error' => $e->getMessage()
            ];
        }

        // Diagnostics de la base de données
        try {
            $diagnostics['database'] = [
                'communication_logs' => [
                    'total_records' => CommunicationLog::count(),
                    'recent_records_24h' => CommunicationLog::where('created_at', '>=', now()->subDay())->count()
                ],
                'communication_schedules' => [
                    'total_records' => CommunicationSchedule::count(),
                    'pending_schedules' => CommunicationSchedule::where('status', 'pending')->count()
                ],
                'communication_campaigns' => [
                    'total_records' => CommunicationCampaign::count(),
                    'active_campaigns' => CommunicationCampaign::whereIn('status', ['running', 'scheduled'])->count()
                ]
            ];
        } catch (Exception $e) {
            $diagnostics['database'] = [
                'status' => 'error',
                'error' => 'Erreur accès base de données: ' . $e->getMessage()
            ];
        }

        return [
            'success' => true,
            'data' => $diagnostics,
            'error' => null
        ];
    }

    /**
     * Test complet du système
     */
    public function runSystemTest(): array
    {
        $tests = [
            'template_service' => false,
            'sms_manager' => false,
            'email_manager' => false,
            'database_connectivity' => false,
            'configuration' => false
        ];

        $errors = [];

        // Test du service de templates
        try {
            $templateTest = $this->templateService->testTemplate('test_message', ['test' => 'valeur']);
            $tests['template_service'] = $templateTest['success'];
            if (!$templateTest['success']) {
                $errors[] = 'TemplateService: ' . $templateTest['error'];
            }
        } catch (Exception $e) {
            $errors[] = 'TemplateService: ' . $e->getMessage();
        }

        // Test SMS Manager
        try {
            $smsTest = $this->smsManager->testConnection();
            $tests['sms_manager'] = $smsTest['success'];
            if (!$smsTest['success']) {
                $errors[] = 'SmsManager: ' . $smsTest['error'];
            }
        } catch (Exception $e) {
            $errors[] = 'SmsManager: ' . $e->getMessage();
        }

        // Test Email Manager
        try {
            $emailTest = $this->emailManager->testConnection();
            $tests['email_manager'] = $emailTest['success'];
            if (!$emailTest['success']) {
                $errors[] = 'EmailManager: ' . $emailTest['error'];
            }
        } catch (Exception $e) {
            $errors[] = 'EmailManager: ' . $e->getMessage();
        }

        // Test connectivité base de données
        try {
            CommunicationLog::count();
            $tests['database_connectivity'] = true;
        } catch (Exception $e) {
            $errors[] = 'Database: ' . $e->getMessage();
        }

        // Test configuration
        try {
            $this->validateSystemConfiguration();
            $tests['configuration'] = true;
        } catch (Exception $e) {
            $errors[] = 'Configuration: ' . $e->getMessage();
        }

        $allTestsPassed = !in_array(false, $tests);

        return [
            'success' => $allTestsPassed,
            'data' => [
                'overall_status' => $allTestsPassed ? 'all_tests_passed' : 'some_tests_failed',
                'test_results' => $tests,
                'errors' => $errors,
                'tests_run' => count($tests),
                'tests_passed' => count(array_filter($tests)),
                'tests_failed' => count(array_filter($tests, fn($t) => !$t)),
                'tested_at' => now()->toISOString()
            ],
            'error' => $allTestsPassed ? null : 'Certains tests ont échoué'
        ];
    }

    /**
     * Valider la configuration système
     */
    private function validateSystemConfiguration(): void
    {
        $errors = [];

        // Vérifier les canaux
        $channels = $this->config['channels'] ?? [];
        if (empty($channels)) {
            $errors[] = 'Aucun canal configuré';
        }

        foreach ($channels as $channel => $config) {
            if ($config['enabled'] ?? false) {
                if (empty($config['default_provider'])) {
                    $errors[] = "Provider par défaut manquant pour {$channel}";
                }
            }
        }

        // Vérifier la configuration des templates
        if (empty(config('communication-templates.templates'))) {
            $errors[] = 'Aucun template configuré';
        }

        // Vérifier la configuration de logging
        if (empty($this->config['logging']['channel'])) {
            $errors[] = 'Canal de logging non configuré';
        }

        if (!empty($errors)) {
            throw new Exception('Erreurs de configuration: ' . implode(', ', $errors));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes de gestion avancée
    |--------------------------------------------------------------------------
    */

    /**
     * Envoyer une communication multi-canal (SMS + Email)
     */
    public function sendMultiChannel(array $recipients, string $templateCode, array $variables = [], array $options = []): array
    {
        try {
            $results = [];
            $channels = $options['channels'] ?? ['sms', 'email'];

            foreach ($channels as $channel) {
                if (!($this->config['channels'][$channel]['enabled'] ?? false)) {
                    continue;
                }

                $channelResults = [];
                foreach ($recipients as $recipient) {
                    // Déterminer le destinataire pour ce canal
                    $channelRecipient = $this->getChannelRecipient($recipient, $channel);

                    if ($channelRecipient) {
                        $result = $this->sendFromTemplate($channel, $channelRecipient, $templateCode, $variables, $options);
                        $channelResults[] = $result;
                    }
                }

                $results[$channel] = [
                    'channel' => $channel,
                    'total_sent' => count($channelResults),
                    'successful' => count(array_filter($channelResults, fn($r) => $r['success'])),
                    'failed' => count(array_filter($channelResults, fn($r) => !$r['success'])),
                    'results' => $channelResults
                ];
            }

            return [
                'success' => true,
                'data' => [
                    'template_code' => $templateCode,
                    'channels_used' => array_keys($results),
                    'results_by_channel' => $results,
                    'sent_at' => now()->toISOString()
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager'
            ];
        }
    }

    /**
     * Obtenir le destinataire pour un canal spécifique
     */
    private function getChannelRecipient($recipient, string $channel): ?string
    {
        if (is_string($recipient)) {
            // Si c'est juste une string, l'utiliser pour tous les canaux
            return $recipient;
        }

        if (is_array($recipient)) {
            // Si c'est un array avec des clés par canal
            return $recipient[$channel] ?? null;
        }

        if (is_object($recipient)) {
            // Si c'est un objet (ex: User model)
            return match ($channel) {
                'sms' => $recipient->telephone ?? $recipient->phone ?? null,
                'email' => $recipient->email ?? null,
                default => null
            };
        }

        return null;
    }

    /**
     * Obtenir un résumé des communications récentes
     */
    public function getRecentActivity(int $limit = 50): array
    {
        try {
            // Valider la limite
            if ($limit > 500) {
                $limit = 500; // Protection contre les requêtes trop lourdes
            }

            $recentLogs = CommunicationLog::orderByDesc('created_at')
                ->limit($limit)
                ->get()
                ->map(function ($log) {
                    return [
                        'id' => $log->id,
                        'channel' => $log->channel,
                        'provider' => $log->provider,
                        'recipient' => $this->maskRecipient($log->channel, $log->recipient),
                        'template_code' => $log->template_code,
                        'status' => $log->status,
                        'cost' => $log->cost,
                        'created_at' => $log->created_at->toISOString(),
                        'created_by_id' => $log->created_by
                    ];
                });

            return [
                'success' => true,
                'data' => [
                    'recent_communications' => $recentLogs,
                    'total_returned' => $recentLogs->count(),
                    'limit' => $limit,
                    'generated_at' => now()->toISOString()
                ],
                'error' => null,
                'manager' => 'CommunicationManager'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'data' => null,
                'manager' => 'CommunicationManager'
            ];
        }
    }
}
