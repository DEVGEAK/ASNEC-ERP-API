<?php

namespace Asnec\Communication\App\Models;

use Asnec\Users\App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunicationSchedule extends Model
{
    protected $table = 'communication_schedules';

    protected $guarded = ['id'];

    protected $casts = [
        'template_variables' => 'array',
        'scheduled_at' => 'datetime',
        'processed_at' => 'datetime'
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
     * Scope pour les communications prêtes à être envoyées
     */
    public function scopeReadyToSend($query)
    {
        return $query->where('status', 'pending')
            ->where('scheduled_at', '<=', now())
            ->whereColumn('attempts', '<', 'max_attempts');
    }

    /**
     * Scope pour filtrer par canal
     */
    public function scopeByChannel($query, $channel)
    {
        return $query->where('channel', $channel);
    }

    /**
     * Scope pour filtrer par statut
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope pour filtrer par priorité
     */
    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope pour les communications urgentes
     */
    public function scopeUrgent($query)
    {
        return $query->whereIn('priority', ['high', 'urgent']);
    }

    /**
     * Scope pour ordonner par priorité puis par date
     */
    public function scopeOrderedByPriority($query)
    {
        return $query->orderByRaw("CASE
            WHEN priority = 'urgent' THEN 1
            WHEN priority = 'high' THEN 2
            WHEN priority = 'normal' THEN 3
            WHEN priority = 'low' THEN 4
            ELSE 5 END")
            ->orderBy('scheduled_at');
    }

    /**
     * Scope pour filtrer par template
     */
    public function scopeByTemplate($query, $templateCode)
    {
        return $query->where('template_code', $templateCode);
    }

    /**
     * Scope pour les communications en retard
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')
            ->where('scheduled_at', '<', now());
    }

    /**
     * Scope pour filtrer par référence métier
     */
    public function scopeByReference($query, $type, $id)
    {
        return $query->where('reference_type', $type)
            ->where('reference_id', $id);
    }

    /**
     * Marquer comme en cours de traitement
     */
    public function markAsProcessing()
    {
        $this->update([
            'status' => 'processing',
            'attempts' => $this->attempts + 1,
            'processed_at' => now()
        ]);

        return $this;
    }

    /**
     * Marquer comme envoyé avec succès
     */
    public function markAsSent()
    {
        $this->update([
            'status' => 'sent',
            'processed_at' => now()
        ]);

        return $this;
    }

    /**
     * Marquer comme échoué
     */
    public function markAsFailed($errorMessage = null)
    {
        $status = $this->attempts >= $this->max_attempts ? 'failed' : 'pending';

        $this->update([
            'status' => $status,
            'error_message' => $errorMessage,
            'processed_at' => now()
        ]);

        return $this;
    }

    /**
     * Annuler la communication programmée
     */
    public function cancel()
    {
        $this->update(['status' => 'cancelled']);
        return $this;
    }

    /**
     * Reporter à une nouvelle date
     */
    public function reschedule(Carbon $newDate)
    {
        $this->update([
            'scheduled_at' => $newDate,
            'status' => 'pending',
            'attempts' => 0,
            'error_message' => null
        ]);

        return $this;
    }

    /**
     * Générer l'aperçu du message
     */
    public function generatePreview()
    {
        $template = $this->getTemplateContent();

        if (!$template) {
            return null;
        }

        $preview = $template;
        foreach ($this->template_variables ?? [] as $key => $value) {
            $preview = str_replace(":{$key}", $value, $preview);
        }

        $this->update(['message_preview' => $preview]);
        return $preview;
    }

    /**
     * Obtenir le template depuis la config
     */
    public function getTemplateContent()
    {
        return config("templates.templates.{$this->template_code}");
    }

    /**
     * Vérifier si peut être retenté
     */
    public function canRetry(): bool
    {
        return $this->attempts < $this->max_attempts && $this->status !== 'sent';
    }

    /**
     * Vérifier si est en retard
     */
    public function isOverdue(): bool
    {
        return $this->scheduled_at->isPast() && $this->status === 'pending';
    }

    /**
     * Vérifier si est urgent
     */
    public function isUrgent(): bool
    {
        return in_array($this->priority, ['high', 'urgent']);
    }

    /**
     * Obtenir le temps restant avant envoi
     */
    public function getTimeUntilSend()
    {
        if ($this->scheduled_at->isPast()) {
            return null;
        }

        return now()->diffInSeconds($this->scheduled_at);
    }

    /**
     * Obtenir le statut formaté
     */
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'pending' => 'En attente',
            'processing' => 'En cours',
            'sent' => 'Envoyé',
            'failed' => 'Échec',
            'cancelled' => 'Annulé',
            default => 'Inconnu'
        };
    }

    /**
     * Obtenir la priorité formatée
     */
    public function getPriorityLabelAttribute()
    {
        return match($this->priority) {
            'low' => 'Faible',
            'normal' => 'Normale',
            'high' => 'Élevée',
            'urgent' => 'Urgente',
            default => 'Normale'
        };
    }

    /**
     * Obtenir le délai depuis la programmation
     */
    public function getAgeAttribute()
    {
        return $this->created_at->diffForHumans();
    }
}
