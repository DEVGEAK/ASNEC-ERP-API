<?php

namespace Asnec\Communication\App\Jobs;

use Asnec\Communication\App\Services\CommunicationManager;
use Asnec\Communication\App\Models\CommunicationLog;
use Asnec\Comptabilite\App\Models\Facture;
use Asnec\Settings\App\Models\Entreprise;
use Asnec\Settings\App\Services\FactureTemplateService;
use Asnec\Tenants\App\Traits\TenantAwareJob;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, TenantAwareJob;

    protected string $email;
    protected ?string $subject;
    protected ?string $message;
    protected ?string $templateCode;
    protected array $templateVariables;
    protected array $options;
    protected ?int $logId;
    protected ?int $userId;

    /**
     * Nombre de tentatives autorisées
     */
    public int $tries = 3;

    /**
     * Délai entre tentatives (en secondes)
     */
    public int $backoff = 120; // Plus long que SMS car emails moins urgents

    /**
     * Timeout du job (en secondes)
     */
    public int $timeout = 300; // 5 minutes pour les gros emails avec PJ

    protected ?int $leadId;
    protected ?int $opportuniteId;
    protected ?int $factureId;
    protected ?string $documentType;

    /**
     * Créer une nouvelle instance du job
     */
    public function __construct($data)
    {
        // Support pour l'ancien format (paramètres individuels)
        if (is_string($data)) {
            $this->email = $data;
            $args = func_get_args();
            $this->subject = $args[1] ?? null;
            $this->message = $args[2] ?? null;
            $this->templateCode = $args[3] ?? null;
            $this->templateVariables = $args[4] ?? [];
            $this->options = $args[5] ?? [];
            $this->logId = $args[6] ?? null;
            $this->userId = $args[7] ?? null;
            $this->leadId = null;
            $this->opportuniteId = null;
        }
        // Support pour le nouveau format (array)
        else if (is_array($data)) {
            $this->email = $data['email'];
            $this->subject = $data['subject'] ?? null;
            $this->message = $data['message'] ?? null;
            $this->templateCode = $data['template_code'] ?? null;
            $this->templateVariables = $data['template_variables'] ?? [];
            $this->options = $data['options'] ?? [];
            $this->logId = $data['log_id'] ?? null;
            $this->userId = $data['user_id'] ?? null;
            $this->leadId = $data['lead_id'] ?? null;
            $this->opportuniteId = $data['opportunite_id'] ?? null;
            $this->factureId = $data['facture_id'] ?? null;
            $this->documentType = $data['document_type'] ?? null;
        }

        // Configuration de la queue
        $this->onQueue($this->getQueueName());

        $this->captureTenant();

        // Priorité selon les options
        if (isset($this->options['priority'])) {
            $this->setPriority($this->options['priority']);
        }

        // Délai d'exécution si spécifié
        if (isset($this->options['delay'])) {
            $this->delay($this->options['delay']);
        }

        // Timeout personnalisé si gros fichiers ou génération PDF
        if ((isset($this->options['attachments']) && count($this->options['attachments']) > 0) || $this->factureId) {
            $this->timeout = 600;
        }
    }

    /**
     * Exécuter le job
     */
    public function handle(CommunicationManager $communicationManager): void
    {
        $this->bootTenant();

        Log::info('[JOB] handle() démarré', [
            'factureId'    => $this->factureId,
            'documentType' => $this->documentType,
            'email'        => $this->maskEmail($this->email),
            'log_id'       => $this->logId,
        ]);

        try {
            $this->logJobStart();

            // Génération et attachement du PDF si demandé
            if ($this->factureId) {
                $this->generateAndAttachPdf();
            }

            // Validation des données
            $this->validateEmailData();

            // Mise à jour du statut si un log existe
            $this->updateLogStatus('processing');

            // Déterminer le type d'envoi
            if ($this->templateCode) {
                $result = $this->sendFromTemplate($communicationManager);
            } else {
                $result = $this->sendMessage($communicationManager);
            }

            // Traitement du résultat
            if ($result['success']) {
                $this->handleSuccess($result);
            } else {
                $this->handleFailure($result['error']);
            }

        } catch (Exception $e) {
            $this->handleException($e);
        }
    }

    /**
     * Gestion de l'échec du job
     */
    public function failed(Exception $e): void
    {
        try {
            $this->logJobFailed($e);

            // Mise à jour du log en base
            $this->updateLogStatus('failed', $e->getMessage());

            // Nettoyage des fichiers temporaires si nécessaire
            $this->cleanupTempFiles();

            // Notification d'échec définitif si configuré
            $this->sendFailureNotification($e);

        } catch (Exception $failedException) {
            Log::error("Erreur lors de la gestion d'échec du SendEmailJob", [
                'job_id' => $this->job?->getJobId(),
                'email' => $this->maskEmail($this->email),
                'original_error' => $e->getMessage(),
                'failure_handling_error' => $failedException->getMessage()
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes d'envoi
    |--------------------------------------------------------------------------
    */

    /**
     * Générer le PDF et l'ajouter aux pièces jointes
     */
    private function generateAndAttachPdf(): void
    {
        Log::info('[PDF] generateAndAttachPdf appelé', [
            'facture_id'    => $this->factureId,
            'document_type' => $this->documentType,
        ]);

        $relations = [
            'tiers',
            'modeReglement',
            'conditionReglement',
            'moyenPaiement',
            'facture_prestations',
            'facture_prestations.prestation',
            'facture_prestations.taxes',
            'facture_prestations.taxes.taxe',
            'facture_prestations.taxes.enfantsTaxes',
            'facture_prestations.taxes.enfantsTaxes.taxe',
        ];

        if ($this->documentType === 'devis') {
            $relations[] = 'lead';
            $facture     = Facture::with($relations)->where('type', 'proforma')->findOrFail($this->factureId);
            Log::info('[PDF] Facture chargée', ['code' => $facture->code, 'type' => $facture->type]);
            $entreprise  = Entreprise::where('actif', true)->first() ?? Entreprise::first();
            $service     = app(FactureTemplateService::class);
            $pdfContent  = $service->renderPdfFromRealFacture($entreprise, $facture);
            $fileName    = 'Devis_' . ($facture->code ?? $facture->id) . '_' . now()->format('Ymd_His') . '.pdf';
            $storagePath = 'temp/devis/' . $fileName;
        } else {
            $facture     = Facture::with($relations)->where('type', 'facture')->findOrFail($this->factureId);
            Log::info('[PDF] Facture chargée', ['code' => $facture->code, 'type' => $facture->type]);
            $entreprise  = Entreprise::where('actif', true)->first() ?? Entreprise::first();
            $service     = app(FactureTemplateService::class);
            $pdfContent  = $service->renderPdfFromRealFacture($entreprise, $facture);
            $fileName    = 'Facture_' . ($facture->code ?? $facture->id) . '_' . now()->format('Ymd_His') . '.pdf';
            $storagePath = 'temp/factures/' . $fileName;
        }

        if (!isset($pdfContent)) {
            $pdfContent = $pdf->output();
        }
        Log::info('[PDF] Contenu généré', ['taille_octets' => strlen($pdfContent)]);

        Storage::put($storagePath, $pdfContent);
        $pdfPath = Storage::path($storagePath);
        Log::info('[PDF] Fichier écrit', ['path' => $pdfPath, 'exists' => file_exists($pdfPath)]);

        $this->options['temp_files'][]  = $pdfPath;
        $this->options['attachments'][] = [
            'path' => $pdfPath,
            'name' => $fileName,
            'mime' => 'application/pdf',
        ];

        Log::info('[PDF] PJ ajoutée aux options', ['fichier' => $fileName]);
    }

    /**
     * Envoyer un email simple
     */
    private function sendMessage(CommunicationManager $communicationManager): array
    {
        if (empty($this->subject)) {
            throw new Exception('Sujet email requis');
        }

        if (empty($this->message)) {
            throw new Exception('Message email requis');
        }

        // Ajouter le sujet aux options
        $options = array_merge($this->options, ['subject' => $this->subject]);

        return $communicationManager->send('email', $this->email, $this->message, $options);
    }

    /**
     * Envoyer un email depuis un template
     */
    private function sendFromTemplate(CommunicationManager $communicationManager): array
    {
        if (empty($this->templateCode)) {
            throw new Exception('Code template requis');
        }

        // Le sujet peut être fourni ou généré automatiquement par EmailManager
        if ($this->subject) {
            $this->options['subject'] = $this->subject;
        }

        return $communicationManager->sendFromTemplate(
            'email',
            $this->email,
            $this->templateCode,
            $this->templateVariables,
            $this->options
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Validation des données
    |--------------------------------------------------------------------------
    */

    /**
     * Valider les données de l'email
     */
    private function validateEmailData(): void
    {
        // Validation de l'adresse email
        if (!filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Adresse email invalide: {$this->email}");
        }

        // Validation selon le type d'envoi
        if ($this->templateCode) {
            // Pour les templates, vérifier que le code existe
            if (empty($this->templateCode)) {
                throw new Exception('Code template requis pour envoi par template');
            }
        } else {
            // Pour l'envoi direct, vérifier sujet et message
            if (empty($this->subject)) {
                throw new Exception('Sujet requis pour envoi direct');
            }
            if (empty($this->message)) {
                throw new Exception('Message requis pour envoi direct');
            }
        }

        // Validation des pièces jointes
        if (isset($this->options['attachments'])) {
            $this->validateAttachments($this->options['attachments']);
        }

        // Validation de la taille totale du message
        $this->validateMessageSize();
    }

    /**
     * Valider les pièces jointes
     */
    private function validateAttachments(array $attachments): void
    {
        foreach ($attachments as $attachment) {
            $path = is_array($attachment) ? $attachment['path'] : $attachment;

            if (!file_exists($path)) {
                throw new Exception("Fichier joint introuvable: " . basename($path));
            }

            // Vérifier la taille du fichier (25MB max par défaut)
            $maxSize = config('communication.email.max_attachment_size', 25 * 1024 * 1024);
            if (filesize($path) > $maxSize) {
                $maxMB = round($maxSize / 1024 / 1024, 1);
                throw new Exception("Fichier trop volumineux: " . basename($path) . " (max {$maxMB}MB)");
            }

            // Vérifier le type de fichier si configuré
            $allowedTypes = config('communication.email.allowed_attachment_types', []);
            if (!empty($allowedTypes)) {
                $extension = pathinfo($path, PATHINFO_EXTENSION);
                if (!in_array(strtolower($extension), $allowedTypes)) {
                    throw new Exception("Type de fichier non autorisé: " . $extension);
                }
            }
        }

        // Vérifier le nombre total de PJ
        $maxAttachments = config('communication.email.max_attachments', 10);
        if (count($attachments) > $maxAttachments) {
            throw new Exception("Trop de pièces jointes (max {$maxAttachments})");
        }
    }

    /**
     * Valider la taille totale du message
     */
    private function validateMessageSize(): void
    {
        $messageSize = strlen($this->message ?? '');
        $subjectSize = strlen($this->subject ?? '');

        // Ajouter la taille des variables de template
        $variablesSize = strlen(json_encode($this->templateVariables));

        $totalSize = $messageSize + $subjectSize + $variablesSize;

        // Limite de 10MB pour le contenu textuel
        $maxSize = config('communication.email.max_message_size', 10 * 1024 * 1024);

        if ($totalSize > $maxSize) {
            $maxMB = round($maxSize / 1024 / 1024, 1);
            throw new Exception("Message trop volumineux (max {$maxMB}MB)");
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion des résultats
    |--------------------------------------------------------------------------
    */

    /**
     * Gérer le succès de l'envoi
     */
    private function handleSuccess(array $result): void
    {
        $this->logJobSuccess($result);

        // Mise à jour du log en base
        $this->updateLogStatus('sent', null, $result);

        // Créer l'historique lead si lead_id est fourni
        if ($this->leadId) {
            $this->createLeadHistorique();
            $this->updateLeadInteractionDate();
        }

        // Enregistrer dans l'historique de l'opportunité si opportunite_id est fourni
        if ($this->opportuniteId) {
            $this->createOpportuniteHistorique();
        }

        // Nettoyage des fichiers temporaires si nécessaire
        $this->cleanupTempFiles();

        // Callback de succès si configuré
        $this->executeSuccessCallback($result);
    }

    /**
     * Créer une activité CRM pour l'envoi d'email
     */
    private function createCrmActivity(): void
    {
        try {
            // Vérifier si le modèle ActiviteCrm existe
            if (!class_exists(\Asnec\Crm\App\Models\ActiviteCrm::class)) {
                Log::warning('ActiviteCrm model not found, skipping activity creation');
                return;
            }

            $description = "Email envoyé à " . $this->maskEmail($this->email);
            if ($this->subject) {
                $description .= "\nSujet: " . $this->subject;
            }

            \Asnec\Crm\App\Models\ActiviteCrm::create([
                'type_activite' => 'email',
                'sujet' => 'Email envoyé - ' . ($this->subject ?? 'Sans sujet'),
                'description' => $description,
                'date_activite' => now(),
                'statut' => 'termine',
                'lead_id' => $this->leadId,
                'user_id' => $this->userId ?? \Illuminate\Support\Facades\Auth::id(),
            ]);

            Log::info('CRM activity created for email', [
                'lead_id' => $this->leadId,
                'email' => $this->maskEmail($this->email)
            ]);
        } catch (Exception $e) {
            Log::error('Failed to create CRM activity for email', [
                'lead_id' => $this->leadId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Enregistrer dans l'historique du lead (HistoriqueLead)
     */
    private function createLeadHistorique(): void
    {
        try {
            if (!class_exists(\Asnec\Crm\App\Models\HistoriqueLead::class)) {
                Log::warning('HistoriqueLead model not found, skipping historique creation');
                return;
            }

            $action      = $this->options['historique_action'] ?? 'email_sent';
            $description = $this->options['historique_description']
                ?? "Email envoyé : " . ($this->subject ?? ($this->templateCode ?? 'Sans sujet'));

            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $this->leadId,
                $action,
                $description,
                [
                    'entity_type'   => 'email',
                    'recipient'     => $this->email,
                    'subject'       => $this->subject,
                    'template_code' => $this->templateCode,
                    'has_attachments' => isset($this->options['attachments']) && count($this->options['attachments']) > 0,
                ]
            );

            Log::info('HistoriqueLead créé pour email', [
                'lead_id' => $this->leadId,
                'action'  => $action,
            ]);
        } catch (Exception $e) {
            Log::error('Failed to create HistoriqueLead for email', [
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

            Log::info('Lead date_derniere_interaction mise à jour', ['lead_id' => $this->leadId]);
        } catch (Exception $e) {
            Log::error('Failed to update Lead interaction date', [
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
            // Vérifier si le modèle HistoriqueOpportunite existe
            if (!class_exists(\Asnec\Crm\App\Models\HistoriqueOpportunite::class)) {
                Log::warning('HistoriqueOpportunite model not found, skipping historique creation');
                return;
            }

            $description = "Email envoyé au " . $this->maskEmail($this->email);
            if ($this->subject) {
                $description .= " : " . (strlen($this->subject) > 50 ? substr($this->subject, 0, 50) . "..." : $this->subject);
            }

            \Asnec\Crm\App\Models\HistoriqueOpportunite::log(
                $this->opportuniteId,
                'email_sent',
                null,
                null,
                null,
                [
                    'entity_type' => 'email',
                    'recipient' => $this->email,
                    'subject' => $this->subject,
                    'description' => $description,
                    'log_id' => $this->logId,
                ]
            );

            Log::info('Historique opportunité créé pour email', [
                'opportunite_id' => $this->opportuniteId,
                'email' => $this->maskEmail($this->email)
            ]);
        } catch (Exception $e) {
            Log::error('Failed to create historique opportunité for email', [
                'opportunite_id' => $this->opportuniteId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Gérer l'échec de l'envoi
     */
    private function handleFailure(string $error): void
    {
        $this->logJobFailure($error);

        // Erreur IP non autorisée : inutile de retenter, fail immédiat
        if ($this->isIpWhitelistError($error)) {
            Log::critical('SendEmailJob — Échec définitif : IP non autorisée sur Brevo. Aucun retry.', [
                'error'   => $error,
                'email'   => $this->maskEmail($this->email),
                'log_id'  => $this->logId,
                'action'  => 'Ajouter l\'IP du serveur sur https://app.brevo.com/security/authorised_ips',
            ]);
            $this->updateLogStatus('failed', $error);
            $this->executeFailureCallback($error);
            $this->cleanupTempFiles();
            $this->fail(new Exception($error));
            return;
        }

        // Si c'est la dernière tentative, marquer comme échoué définitivement
        if ($this->attempts() >= $this->tries) {
            $this->updateLogStatus('failed', $error);
            $this->executeFailureCallback($error);
            $this->cleanupTempFiles();
        } else {
            // Sinon, programmer une nouvelle tentative
            $this->updateLogStatus('pending', "Tentative {$this->attempts()}/{$this->tries}: {$error}");
        }

        // Re-lancer l'exception pour déclencher le retry
        throw new Exception($error);
    }

    /**
     * Détecter si l'erreur est liée à une IP non autorisée sur Brevo
     */
    private function isIpWhitelistError(string $error): bool
    {
        $lower = strtolower($error);
        return str_contains($lower, 'brevo_ip_not_whitelisted')
            || str_contains($lower, 'unrecognised ip')
            || str_contains($lower, 'unrecognized ip')
            || str_contains($lower, 'authorised_ips');
    }

    /**
     * Gérer les exceptions du job
     */
    private function handleException(Exception $e): void
    {
        $this->logJobException($e);

        // Si c'est la dernière tentative
        if ($this->attempts() >= $this->tries) {
            $this->updateLogStatus('failed', 'Erreur job: ' . $e->getMessage());
            $this->cleanupTempFiles();
        }

        throw $e; // Re-lancer pour le système de queue
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion du log en base de données
    |--------------------------------------------------------------------------
    */

    /**
     * Mettre à jour le statut du log
     */
    private function updateLogStatus(string $status, ?string $error = null, ?array $result = null): void
    {
        if (!$this->logId) {
            return;
        }

        try {
            $updateData = [
                'status' => $status,
                'updated_at' => now()
            ];

            switch ($status) {
                case 'processing':
                    // Pas de champs supplémentaires
                    break;

                case 'sent':
                    $updateData['sent_at'] = now();
                    if ($result) {
                        $updateData['external_id'] = $result['data']['message_id'] ?? null;
                        $updateData['provider_response'] = $result['data'] ?? null;
                        $updateData['cost'] = $result['data']['cost'] ?? null;
                    }
                    break;

                case 'failed':
                    $updateData['failed_at'] = now();
                    $updateData['error_message'] = $error;
                    break;

                case 'pending':
                    $updateData['error_message'] = $error;
                    break;
            }

            CommunicationLog::where('id', $this->logId)->update($updateData);

        } catch (Exception $e) {
            Log::error("Impossible de mettre à jour le log Email", [
                'log_id' => $this->logId,
                'status' => $status,
                'error' => $e->getMessage()
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Gestion des fichiers temporaires
    |--------------------------------------------------------------------------
    */

    /**
     * Nettoyer les fichiers temporaires
     */
    private function cleanupTempFiles(): void
    {
        if (!isset($this->options['temp_files'])) {
            return;
        }

        foreach ($this->options['temp_files'] as $tempFile) {
            try {
                if (file_exists($tempFile)) {
                    unlink($tempFile);
                    Log::debug("Fichier temporaire supprimé", ['file' => $tempFile]);
                }
            } catch (Exception $e) {
                Log::warning("Impossible de supprimer le fichier temporaire", [
                    'file' => $tempFile,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Callbacks et notifications
    |--------------------------------------------------------------------------
    */

    /**
     * Exécuter le callback de succès
     */
    private function executeSuccessCallback(array $result): void
    {
        if (isset($this->options['success_callback']) && is_callable($this->options['success_callback'])) {
            try {
                call_user_func($this->options['success_callback'], $result, $this->email, $this->templateCode);
            } catch (Exception $e) {
                Log::warning("Erreur callback succès SendEmailJob", [
                    'email' => $this->maskEmail($this->email),
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Exécuter le callback d'échec
     */
    private function executeFailureCallback(string $error): void
    {
        if (isset($this->options['failure_callback']) && is_callable($this->options['failure_callback'])) {
            try {
                call_user_func($this->options['failure_callback'], $error, $this->email, $this->templateCode);
            } catch (Exception $e) {
                Log::warning("Erreur callback échec SendEmailJob", [
                    'email' => $this->maskEmail($this->email),
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Envoyer une notification d'échec définitif
     */
    private function sendFailureNotification(Exception $e): void
    {
        $failureConfig = config('communication.notifications.job_failures', []);

        if (!($failureConfig['enabled'] ?? false)) {
            return;
        }

        $notificationData = [
            'job_type' => 'SendEmailJob',
            'email' => $this->maskEmail($this->email),
            'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
            'template_code' => $this->templateCode,
            'error' => $e->getMessage(),
            'attempts' => $this->attempts(),
            'failed_at' => now()->toISOString(),
            'user_id' => $this->userId,
            'has_attachments' => isset($this->options['attachments']) && count($this->options['attachments']) > 0
        ];

        // Ici, vous pourriez envoyer une notification à l'admin
        Log::critical("Email Job échec définitif", $notificationData);
    }

    /*
    |--------------------------------------------------------------------------
    | Configuration et utilitaires
    |--------------------------------------------------------------------------
    */

    /**
     * Obtenir le nom de la queue
     */
    private function getQueueName(): string
    {
        $priority = $this->options['priority'] ?? 'normal';

        return match ($priority) {
            'urgent' => config('communication.queues.email_urgent', 'email-urgent'),
            'high' => config('communication.queues.email_high', 'email-high'),
            'low' => config('communication.queues.email_low', 'email-low'),
            default => config('communication.channels.email.queue', 'email')
        };
    }

    /**
     * Définir la priorité du job
     */
    private function setPriority(string $priority): void
    {
        switch ($priority) {
            case 'urgent':
                $this->backoff = 60; // Retry plus rapide
                $this->tries = 5; // Plus de tentatives
                break;
            case 'high':
                $this->backoff = 90;
                $this->tries = 4;
                break;
            case 'low':
                $this->backoff = 300; // Retry plus lent (5min)
                $this->tries = 2; // Moins de tentatives
                break;
        }
    }

    /**
     * Masquer l'adresse email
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
     * Obtenir les tags pour les métriques
     */
    public function tags(): array
    {
        return [
            'type:email',
            'template:' . ($this->templateCode ?? 'direct'),
            'priority:' . ($this->options['priority'] ?? 'normal'),
            'provider:' . ($this->options['provider'] ?? 'default'),
            'has_attachments:' . (isset($this->options['attachments']) && count($this->options['attachments']) > 0 ? 'yes' : 'no')
        ];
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
        try {
            $logChannel = config('logging.channels.communication') ? 'communication' : null;
            $logger = $logChannel ? Log::channel($logChannel) : Log::getFacadeRoot();
            
            $logger->info("SendEmailJob started", [
                'job_id' => $this->job?->getJobId(),
                'email' => $this->maskEmail($this->email),
                'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
                'template_code' => $this->templateCode,
                'message_length' => $this->message ? strlen($this->message) : null,
                'has_attachments' => isset($this->options['attachments']) && count($this->options['attachments']) > 0,
                'attachments_count' => isset($this->options['attachments']) ? count($this->options['attachments']) : 0,
                'attempt' => $this->attempts(),
                'max_attempts' => $this->tries,
                'log_id' => $this->logId,
                'user_id' => $this->userId,
                'queue' => $this->queue,
                'options' => array_keys($this->options)
            ]);
        } catch (\Exception $e) {
            // Fallback sur le log par défaut si le canal communication n'existe pas
            Log::info("SendEmailJob started", [
                'job_id' => $this->job?->getJobId(),
                'email' => $this->maskEmail($this->email),
                'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
                'log_id' => $this->logId,
                'error' => 'Canal communication non disponible: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Log du succès du job
     */
    private function logJobSuccess(array $result): void
    {
        Log::channel('communication')->info("SendEmailJob completed successfully", [
            'job_id' => $this->job?->getJobId(),
            'email' => $this->maskEmail($this->email),
            'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
            'template_code' => $this->templateCode,
            'attempt' => $this->attempts(),
            'log_id' => $this->logId,
            'message_id' => $result['data']['message_id'] ?? null,
            'provider' => $result['data']['provider'] ?? null,
            'cost' => $result['data']['cost'] ?? null,
            'content_type' => $result['data']['content_type'] ?? null
        ]);
    }

    /**
     * Log de l'échec du job (avec retry)
     */
    private function logJobFailure(string $error): void
    {
        Log::channel('communication')->warning("SendEmailJob failed (will retry)", [
            'job_id' => $this->job?->getJobId(),
            'email' => $this->maskEmail($this->email),
            'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
            'template_code' => $this->templateCode,
            'error' => $error,
            'attempt' => $this->attempts(),
            'max_attempts' => $this->tries,
            'will_retry' => $this->attempts() < $this->tries,
            'next_retry_in' => $this->backoff . 's',
            'log_id' => $this->logId
        ]);
    }

    /**
     * Log de l'échec définitif du job
     */
    private function logJobFailed(Exception $e): void
    {
        Log::channel('communication')->error("SendEmailJob failed permanently", [
            'job_id' => $this->job?->getJobId(),
            'email' => $this->maskEmail($this->email),
            'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
            'template_code' => $this->templateCode,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'total_attempts' => $this->attempts(),
            'log_id' => $this->logId,
            'user_id' => $this->userId,
            'failed_at' => now()->toISOString()
        ]);
    }

    /**
     * Log des exceptions du job
     */
    private function logJobException(Exception $e): void
    {
        Log::channel('communication')->error("SendEmailJob exception", [
            'job_id' => $this->job?->getJobId(),
            'email' => $this->maskEmail($this->email),
            'subject' => $this->subject ? substr($this->subject, 0, 50) : null,
            'template_code' => $this->templateCode,
            'exception' => get_class($e),
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'attempt' => $this->attempts(),
            'log_id' => $this->logId,
            'trace' => $e->getTraceAsString()
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Méthodes statiques pour dispatch
    |--------------------------------------------------------------------------
    */

    /**
     * Dispatcher un email simple
     */
    public static function dispatchEmail(
        string $email,
        string $subject,
        string $message,
        array $options = [],
        ?int $userId = null
    ): void {
        self::dispatch($email, $subject, $message, null, [], $options, null, $userId);
    }

    /**
     * Dispatcher un email depuis un template
     */
    public static function dispatchTemplate(
        string $email,
        string $templateCode,
        array $variables = [],
        array $options = [],
        ?int $userId = null
    ): void {
        self::dispatch($email, null, null, $templateCode, $variables, $options, null, $userId);
    }

    /**
     * Dispatcher avec un sujet et template
     */
    public static function dispatchTemplateWithSubject(
        string $email,
        string $subject,
        string $templateCode,
        array $variables = [],
        array $options = [],
        ?int $userId = null
    ): void {
        self::dispatch($email, $subject, null, $templateCode, $variables, $options, null, $userId);
    }

    /**
     * Dispatcher avec un log existant
     */
    public static function dispatchWithLog(
        int $logId,
        string $email,
        ?string $subject = null,
        ?string $message = null,
        ?string $templateCode = null,
        array $variables = [],
        array $options = [],
        ?int $userId = null
    ): void {
        self::dispatch($email, $subject, $message, $templateCode, $variables, $options, $logId, $userId);
    }

    /**
     * Dispatcher un email avec pièces jointes
     */
    public static function dispatchWithAttachments(
        string $email,
        string $subject,
        string $message,
        array $attachments,
        array $options = [],
        ?int $userId = null
    ): void {
        $options['attachments'] = $attachments;
        self::dispatch($email, $subject, $message, null, [], $options, null, $userId);
    }

    /**
     * Dispatcher un email urgent (priorité haute)
     */
    public static function dispatchUrgent(
        string $email,
        string $templateCode,
        array $variables = [],
        ?int $userId = null
    ): void {
        $options = ['priority' => 'urgent'];
        self::dispatch($email, null, null, $templateCode, $variables, $options, null, $userId);
    }
}
