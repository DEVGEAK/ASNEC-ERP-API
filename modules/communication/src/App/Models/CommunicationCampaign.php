<?php

namespace Asnec\Communication\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunicationCampaign extends Model
{
    protected $table = 'communication_campaigns';

    protected $guarded = ['id'];

    protected $casts = [
        'template_variables' => 'array',
        'recipients' => 'array',
        'scheduled_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'approved_at' => 'datetime',
        'estimated_cost' => 'decimal:4',
        'actual_cost' => 'decimal:4',
        'progress_log' => 'array',
        'requires_approval' => 'boolean'
    ];

    /**
     * Relation avec l'utilisateur créateur
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur modificateur
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Relation avec l'approbateur
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Relation avec les logs de communication
     */
    public function logs(): HasMany
    {
        return $this->hasMany(CommunicationLog::class, 'campaign_id', 'id');
    }

    /**
     * Scope pour les campagnes en attente d'approbation
     */
    public function scopePendingApproval($query)
    {
        return $query->where('requires_approval', true)
            ->whereNull('approved_at');
    }

    /**
     * Scope pour les campagnes prêtes à être lancées
     */
    public function scopeReadyToStart($query)
    {
        return $query->where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->where(function($q) {
                $q->where('requires_approval', false)
                    ->orWhereNotNull('approved_at');
            });
    }

    /**
     * Scope pour les campagnes actives
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['running', 'paused']);
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope pour filtrer par canal
     */
    public function scopeByChannel($query, $channel)
    {
        return $query->where('channel', $channel);
    }

    /**
     * Scope pour filtrer par créateur
     */
    public function scopeByCreator($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Démarrer la campagne
     */
    public function start()
    {
        $this->update([
            'status' => 'running',
            'started_at' => now()
        ]);

        $this->logProgress('Campagne démarrée');
        return $this;
    }

    /**
     * Mettre en pause la campagne
     */
    public function pause()
    {
        $this->update(['status' => 'paused']);
        $this->logProgress('Campagne mise en pause');
        return $this;
    }

    /**
     * Reprendre la campagne
     */
    public function resume()
    {
        $this->update(['status' => 'running']);
        $this->logProgress('Campagne reprise');
        return $this;
    }

    /**
     * Terminer la campagne
     */
    public function complete()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);

        $this->logProgress('Campagne terminée');
        return $this;
    }

    /**
     * Marquer la campagne comme échouée
     */
    public function markAsFailed($reason = null)
    {
        $this->update(['status' => 'failed']);
        $this->logProgress("Campagne échouée: {$reason}");
        return $this;
    }

    /**
     * Approuver la campagne
     */
    public function approve(User $approver, $notes = null)
    {
        $this->update([
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_notes' => $notes
        ]);

        $this->logProgress("Campagne approuvée par {$approver->name}");
        return $this;
    }

    /**
     * Mettre à jour les compteurs
     */
    public function updateCounts()
    {
        $this->update([
            'sent_count' => $this->logs()->whereIn('status', ['sent', 'delivered'])->count(),
            'delivered_count' => $this->logs()->where('status', 'delivered')->count(),
            'failed_count' => $this->logs()->where('status', 'failed')->count()
        ]);

        return $this;
    }

    /**
     * Calculer le pourcentage de progression
     */
    public function getProgressPercentage(): float
    {
        if ($this->total_recipients == 0) {
            return 0;
        }

        $processed = $this->sent_count + $this->failed_count;
        return round(($processed / $this->total_recipients) * 100, 2);
    }

    /**
     * Obtenir le taux de succès
     */
    public function getSuccessRate(): float
    {
        $total = $this->sent_count + $this->failed_count;

        if ($total == 0) {
            return 0;
        }

        return round(($this->sent_count / $total) * 100, 2);
    }

    /**
     * Obtenir la durée d'exécution
     */
    public function getDuration()
    {
        if (!$this->started_at) {
            return null;
        }

        $endTime = $this->completed_at ?? now();
        return $this->started_at->diffInSeconds($endTime);
    }

    /**
     * Ajouter une entrée au log de progression
     */
    public function logProgress($message)
    {
        $log = $this->progress_log ?? [];
        $log[] = [
            'timestamp' => now()->toISOString(),
            'message' => $message,
            'sent_count' => $this->sent_count,
            'failed_count' => $this->failed_count,
            'progress' => $this->getProgressPercentage()
        ];

        $this->update(['progress_log' => $log]);
        return $this;
    }

    /**
     * Vérifier si la campagne est terminée
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Vérifier si la campagne est approuvée
     */
    public function isApproved(): bool
    {
        return !$this->requires_approval || $this->approved_at !== null;
    }

    /**
     * Vérifier si la campagne est en cours
     */
    public function isRunning(): bool
    {
        return $this->status === 'running';
    }

    /**
     * Vérifier si la campagne peut être lancée
     */
    public function canStart(): bool
    {
        return $this->status === 'scheduled' && $this->isApproved();
    }

    /**
     * Obtenir les destinataires restants
     */
    public function getRemainingRecipients(): array
    {
        $sent = $this->logs()->pluck('recipient')->toArray();
        return array_diff($this->recipients, $sent);
    }

    /**
     * Obtenir le template depuis la config
     */
    public function getTemplateContent()
    {
        return config("templates.templates.{$this->template_code}");
    }

    /**
     * Prévisualiser le message de la campagne
     */
    public function previewMessage(): string
    {
        $template = $this->getTemplateContent();

        if (!$template) {
            return 'Template non trouvé';
        }

        $content = $template;
        foreach ($this->template_variables ?? [] as $key => $value) {
            $content = str_replace(":{$key}", $value, $content);
        }

        return $content;
    }

    /**
     * Obtenir le statut formaté
     */
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'draft' => 'Brouillon',
            'scheduled' => 'Programmée',
            'running' => 'En cours',
            'paused' => 'En pause',
            'completed' => 'Terminée',
            'failed' => 'Échec',
            default => 'Inconnu'
        };
    }

    /**
     * Calculer le coût estimé basé sur les destinataires
     */
    public function calculateEstimatedCost($costPerMessage = 0.05)
    {
        $estimated = $this->total_recipients * $costPerMessage;
        $this->update(['estimated_cost' => $estimated]);
        return $estimated;
    }

    /**
     * Calculer le coût réel depuis les logs
     */
    public function calculateActualCost()
    {
        $actual = $this->logs()->sum('cost') ?? 0;
        $this->update(['actual_cost' => $actual]);
        return $actual;
    }
}
