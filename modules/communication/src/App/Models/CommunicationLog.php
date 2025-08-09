<?php

namespace Asnec\Communication\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunicationLog extends Model
{
    protected $table = 'communication_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'template_variables' => 'array',
        'provider_response' => 'array',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'failed_at' => 'datetime',
        'cost' => 'decimal:4'
    ];

    /**
     * Relation avec l'utilisateur créateur
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec la campagne (si applicable)
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CommunicationCampaign::class, 'campaign_id');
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
     * Scope pour filtrer par période
     */
    public function scopeInPeriod($query, $startDate, $endDate = null)
    {
        $query->whereDate('created_at', '>=', $startDate);

        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        return $query;
    }

    /**
     * Scope pour les communications échouées
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope pour les communications livrées
     */
    public function scopeDelivered($query)
    {
        return $query->where('status', 'delivered');
    }

    /**
     * Scope pour les communications envoyées (sent ou delivered)
     */
    public function scopeSent($query)
    {
        return $query->whereIn('status', ['sent', 'delivered']);
    }

    /**
     * Scope pour filtrer par provider
     */
    public function scopeByProvider($query, $provider)
    {
        return $query->where('provider', $provider);
    }

    /**
     * Scope pour filtrer par template
     */
    public function scopeByTemplate($query, $templateCode)
    {
        return $query->where('template_code', $templateCode);
    }

    /**
     * Marquer comme envoyé
     */
    public function markAsSent($externalId = null, $providerResponse = null)
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
            'external_id' => $externalId,
            'provider_response' => $providerResponse
        ]);

        return $this;
    }

    /**
     * Marquer comme livré
     */
    public function markAsDelivered()
    {
        $this->update([
            'status' => 'delivered',
            'delivered_at' => now()
        ]);

        return $this;
    }

    /**
     * Marquer comme échoué
     */
    public function markAsFailed($errorMessage = null)
    {
        $this->update([
            'status' => 'failed',
            'failed_at' => now(),
            'error_message' => $errorMessage
        ]);

        return $this;
    }

    /**
     * Obtenir le destinataire masqué (pour RGPD)
     */
    public function getMaskedRecipientAttribute()
    {
        if ($this->channel === 'sms') {
            return substr($this->recipient, 0, 2) . '*****' . substr($this->recipient, -2);
        }

        if ($this->channel === 'email') {
            $parts = explode('@', $this->recipient);
            if (count($parts) == 2) {
                return substr($parts[0], 0, 2) . '***@' . $parts[1];
            }
        }

        return '***';
    }

    /**
     * Obtenir le statut formaté en français
     */
    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'pending' => 'En attente',
            'sent' => 'Envoyé',
            'delivered' => 'Livré',
            'failed' => 'Échec',
            default => 'Inconnu'
        };
    }

    /**
     * Obtenir le canal formaté en français
     */
    public function getChannelLabelAttribute()
    {
        return match($this->channel) {
            'sms' => 'SMS',
            'email' => 'Email',
            'push' => 'Push',
            default => 'Inconnu'
        };
    }

    /**
     * Vérifier si la communication est en attente
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Vérifier si la communication a été envoyée
     */
    public function isSent(): bool
    {
        return in_array($this->status, ['sent', 'delivered']);
    }

    /**
     * Vérifier si la communication a échoué
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Vérifier si la communication a été livrée
     */
    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    /**
     * Obtenir le template depuis la config
     */
    public function getTemplateContent()
    {
        if (!$this->template_code) {
            return null;
        }

        return config("templates.templates.{$this->template_code}");
    }

    /**
     * Reconstituer le message depuis le template et les variables
     */
    public function reconstructMessage()
    {
        $template = $this->getTemplateContent();

        if (!$template || !$this->template_variables) {
            return $this->message;
        }

        $content = $template;
        foreach ($this->template_variables as $key => $value) {
            $content = str_replace(":{$key}", $value, $content);
        }

        return $content;
    }

    /**
     * Obtenir la durée entre envoi et livraison
     */
    public function getDeliveryDuration()
    {
        if (!$this->sent_at || !$this->delivered_at) {
            return null;
        }

        return $this->sent_at->diffInSeconds($this->delivered_at);
    }

    /**
     * Vérifier si c'est un message de campagne
     */
    public function isCampaignMessage(): bool
    {
        return !empty($this->campaign_id);
    }

    /**
     * Obtenir les statistiques par provider
     */
    public static function getProviderStats($period = '7days')
    {
        $startDate = match($period) {
            '24hours' => now()->subDay(),
            '7days' => now()->subWeek(),
            '30days' => now()->subMonth(),
            default => now()->subWeek()
        };

        return self::selectRaw('
                provider,
                COUNT(*) as total,
                SUM(CASE WHEN status IN ("sent", "delivered") THEN 1 ELSE 0 END) as successful,
                SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) as failed,
                AVG(cost) as avg_cost,
                SUM(cost) as total_cost
            ')
            ->where('created_at', '>=', $startDate)
            ->groupBy('provider')
            ->get();
    }
}
