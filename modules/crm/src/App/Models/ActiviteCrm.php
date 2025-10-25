<?php

namespace Asnec\Crm\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Agenda\App\Traits\HasEvenementsAgenda;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActiviteCrm extends Model
{
    use HasFactory, HasEvenementsAgenda;

    protected $table = 'activite_crm';

    protected $guarded = [];

    protected $casts = [
        'date_debut' => 'datetime',
        'date_fin' => 'datetime',
        'date_echeance' => 'datetime',
        'participants' => 'array',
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
     * Relation avec le type d'activité
     */
    public function typeActivite(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(TypeActiviteTiers::class, 'type_activites_tiers_id');
    }

    /**
     * Relation avec l'utilisateur qui a créé
     */
    public function createdBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur qui a modifié
     */
    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope pour récupérer les activités d'un tiers
     */
    public function scopeByTiers($query, $tiersId)
    {
        return $query->where('tiers_id', $tiersId);
    }

    /**
     * Scope pour récupérer les activités d'un lead
     */
    public function scopeByLead($query, $leadId)
    {
        return $query->where('lead_id', $leadId);
    }

    /**
     * Scope pour récupérer les activités d'une opportunité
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
     * Scope pour les activités à venir
     */
    public function scopeAVenir($query)
    {
        return $query->whereIn('statut', ['PLANIFIE', 'EN_COURS'])
                    ->where('date_debut', '>=', now());
    }

    /**
     * Scope pour les activités en retard
     */
    public function scopeEnRetard($query)
    {
        return $query->whereIn('statut', ['PLANIFIE', 'EN_COURS'])
                    ->where('date_echeance', '<', now());
    }

    /**
     * Scope pour les activités terminées
     */
    public function scopeTerminees($query)
    {
        return $query->where('statut', 'TERMINE');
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
            'EN_COURS' => 'orange',
            'TERMINE' => 'green',
            'ANNULE' => 'red',
            default => 'gray'
        };
    }

    /**
     * Vérifier si l'activité est en retard
     */
    public function getEstEnRetardAttribute(): bool
    {
        return in_array($this->statut, ['PLANIFIE', 'EN_COURS']) &&
               $this->date_echeance &&
               $this->date_echeance < now();
    }

    /**
     * Boot method pour gérer les automatismes
     */
    protected static function boot()
    {
        parent::boot();

        // Avant la création
        static::creating(function ($activite) {
            if ($activite->statut === 'TERMINE' && !$activite->date_fin) {
                $activite->date_fin = now();
            }
        });

        // Avant la mise à jour
        static::updating(function ($activite) {
            if ($activite->statut === 'TERMINE' && !$activite->date_fin) {
                $activite->date_fin = now();
            } elseif ($activite->statut !== 'TERMINE') {
                $activite->date_fin = null;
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

