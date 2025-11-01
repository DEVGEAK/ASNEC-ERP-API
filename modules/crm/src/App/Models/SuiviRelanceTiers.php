<?php

namespace Asnec\Crm\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Agenda\App\Traits\HasEvenementsAgenda;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuiviRelanceTiers extends Model
{
    use HasFactory, HasEvenementsAgenda;

    protected $table = 'suivi_relances_tiers';

    protected $guarded = [];

    protected $casts = [
        'date_prevue' => 'datetime',
        'date_realisee' => 'datetime',
        'prochaine_relance' => 'datetime',
    ];

    /**
     * Relation avec le tiers
     */
    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec le lead
     */
    public function lead(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /**
     * Relation avec l'opportunité
     */
    public function opportunite(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Opportunite::class, 'opportunite_id');
    }

    /**
     * Relation avec l'objet de relance
     */
    public function objetRelance(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ObjetRelance::class, 'objet_relance_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé
     */
    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié
     */
    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope pour récupérer les relances d'un tiers
     */
    public function scopeByTiers($query, $tiersId)
    {
        return $query->where('tiers_id', $tiersId);
    }

    /**
     * Scope pour récupérer les relances d'un lead
     */
    public function scopeByLead($query, $leadId)
    {
        return $query->where('lead_id', $leadId);
    }

    /**
     * Scope pour récupérer les relances d'une opportunité
     */
    public function scopeByOpportunite($query, $opportuniteId)
    {
        return $query->where('opportunite_id', $opportuniteId);
    }

    /**
     * Scope pour récupérer par statut
     */
    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope pour récupérer par priorité
     */
    public function scopeByPriorite($query, $priorite)
    {
        return $query->where('priorite', $priorite);
    }

    /**
     * Scope pour les relances à venir
     */
    public function scopeAVenir($query)
    {
        return $query->whereIn('statut', ['PLANIFIE', 'REPORTE'])
                    ->where('date_prevue', '>=', now());
    }

    /**
     * Scope pour les relances en retard
     */
    public function scopeEnRetard($query)
    {
        return $query->whereIn('statut', ['PLANIFIE', 'REPORTE'])
                    ->where('date_prevue', '<', now());
    }

    /**
     * Scope pour les relances réalisées
     */
    public function scopeRealisees($query)
    {
        return $query->where('statut', 'REALISE');
    }

    /**
     * Obtenir la couleur de priorité pour l'affichage
     */
    public function getCouleurPrioriteAttribute(): string
    {
        return match($this->priorite) {
            'BASSE' => 'gray',
            'NORMALE' => 'blue',
            'HAUTE' => 'orange',
            'URGENTE' => 'red',
            default => 'gray'
        };
    }

    /**
     * Obtenir la couleur de statut pour l'affichage
     */
    public function getCouleurStatutAttribute(): string
    {
        return match($this->statut) {
            'PLANIFIE' => 'blue',
            'REALISE' => 'green',
            'REPORTE' => 'orange',
            'ANNULE' => 'red',
            default => 'gray'
        };
    }

    /**
     * Vérifier si la relance est en retard
     */
    public function getEstEnRetardAttribute(): bool
    {
        return in_array($this->statut, ['PLANIFIE', 'REPORTE']) &&
               $this->date_prevue < now()->toDateString();
    }

    /**
     * Obtenir le libellé du canal de communication
     */
    public function getLibelleCanalAttribute(): string
    {
        return match($this->canal_communication) {
            'TEL' => 'Téléphone',
            'EMAIL' => 'Email',
            'SMS' => 'SMS',
            'COURRIER' => 'Courrier',
            'VISITE' => 'Visite',
            default => $this->canal_communication
        };
    }

    /**
     * Boot method pour gérer les automatismes
     */
    protected static function boot()
    {
        parent::boot();

        // Avant la création
        static::creating(function ($suivi) {
            if ($suivi->statut === 'REALISE' && !$suivi->date_realisee) {
                $suivi->date_realisee = now()->toDateString();
            }
        });

        // Avant la mise à jour
        static::updating(function ($suivi) {
            if ($suivi->statut === 'REALISE' && !$suivi->date_realisee) {
                $suivi->date_realisee = now()->toDateString();
            } elseif ($suivi->statut !== 'REALISE') {
                $suivi->date_realisee = null;
            }
        });
    }

    /**
     * Obtenir le module source pour l'agenda
     */
    protected function getModuleSource(): string
    {
        return 'crm';
    }
}

