<?php

namespace Asnec\Referentiels\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StatutTiers extends Model
{
    use HasFactory;

    protected $table = 'statut_tiers';

    protected $guarded = [];

    protected $casts = [
        'etat' => 'boolean',
        'date_devenir' => 'date',
        'date_conversation' => 'date',
    ];

    /**
     * Relation avec le tiers
     */
    public function tiers(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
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
     * Scope pour récupérer les statuts actifs
     */
    public function scopeActifs($query)
    {
        return $query->where('etat', true);
    }

    /**
     * Scope pour récupérer les statuts par type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope pour récupérer le statut actuel d'un tiers
     */
    public function scopeStatutActuel($query, $tiersId)
    {
        return $query->where('tiers_id', $tiersId)
                    ->where('etat', true)
                    ->orderBy('date_devenir', 'desc');
    }

    /**
     * Scope pour récupérer l'historique des statuts d'un tiers
     */
    public function scopeHistorique($query, $tiersId)
    {
        return $query->where('tiers_id', $tiersId)
                    ->orderBy('date_devenir', 'desc');
    }

    /**
     * Obtenir le libellé du type
     */
    public function getTypeLibelleAttribute(): string
    {
        return match($this->type) {
            'PROSPECT' => 'Prospect',
            'CLIENT' => 'Client',
            'FOURNISSEUR' => 'Fournisseur',
            default => 'Inconnu'
        };
    }

    /**
     * Obtenir le statut sous forme de texte
     */
    public function getEtatLibelleAttribute(): string
    {
        return $this->etat ? 'Actif' : 'Inactif';
    }

    /**
     * Vérifier si c'est une conversion
     */
    public function getIsConversionAttribute(): bool
    {
        return !is_null($this->date_conversation);
    }
}