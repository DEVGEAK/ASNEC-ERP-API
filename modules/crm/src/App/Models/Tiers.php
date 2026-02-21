<?php

namespace Asnec\Crm\App\Models;

use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Asnec\Crm\App\Models\Ville;
use Asnec\Crm\App\Models\SourceLead;
use Asnec\Crm\App\Models\SecteurActiviteTiers;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;

class Tiers extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'actif' => 'boolean',
        'date_premier_contact' => 'date',
        'date_derniere_action' => 'date',
        'ville_id' => 'integer',
        'compte_client_id' => 'integer',
        'compte_fournisseur_id' => 'integer',
        'compte_defaut_client_id' => 'integer',
        'compte_defaut_fournisseur_id' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            $model->code_tiers = self::generateCode($model->type);
        });
    }

    public static function generateCode($type)
    {
        $prefix = match($type) {
            'CLIENT' => 'CLI',
            'FOURNISSEUR' => 'FOU',
            default => 'TIE'
        };
        
        $lastTiers = self::withTrashed()
            ->where('type', $type)
            ->orderBy('id', 'desc')
            ->first();
        
        $nextNumber = $lastTiers ? $lastTiers->id + 1 : 1;
        
        return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }

    public function created_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updated_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByTypePersonne($query, $typePersonne)
    {
        return $query->where('type_personne', $typePersonne);
    }

    public function scopeClients($query)
    {
        return $query->where('type', 'CLIENT');
    }

    public function scopeProspects($query)
    {
        return $query->where('type', 'PROSPECT');
    }

    public function scopeFournisseurs($query)
    {
        return $query->where('type', 'FOURNISSEUR');
    }

    /**
     * Relation avec les statuts du tiers
     */
    public function statuts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StatutTiers::class, 'tiers_id');
    }

    /**
     * Relation avec les opportunités du tiers
     */
    public function opportunites(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Opportunite::class, 'tiers_id');
    }

    /**
     * Relation avec les factures du tiers (devis, factures, avoirs)
     */
    public function factures(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Asnec\Comptabilite\App\Models\Facture::class, 'tiers_id');
    }

    /**
     * Récupérer le statut actuel du tiers
     */
    public function statutActuel(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(StatutTiers::class, 'tiers_id')
                    ->where('etat', true)
                    ->orderBy('date_devenir', 'desc');
    }

    /**
     * Récupérer tous les statuts actifs du tiers
     */
    public function statutsActifs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(StatutTiers::class, 'tiers_id')
                    ->where('etat', true)
                    ->orderBy('date_devenir', 'desc');
    }

    /**
     * Vérifier si le tiers a un statut spécifique actif
     */
    public function hasStatutActif($type): bool
    {
        return $this->statutsActifs()
                    ->where('type', $type)
                    ->exists();
    }

    /**
     * Obtenir tous les types de statuts actifs
     */
    public function getTypesStatutsActifs(): array
    {
        return $this->statutsActifs()
                    ->pluck('type')
                    ->unique()
                    ->toArray();
    }

    /**
     * Relation avec les contacts du tiers
     */
    public function contacts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContactTiers::class, 'tiers_id');
    }

    /**
     * Relation avec les relances du tiers
     */
    public function relances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SuiviRelanceTiers::class, 'tiers_id');
    }

    /**
     * Récupérer le contact principal du tiers
     */
    public function contactPrincipal(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ContactTiers::class, 'tiers_id')
                    ->where('contact_principal', true);
    }

    /**
     * Récupérer tous les contacts actifs du tiers
     */
    public function contactsActifs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContactTiers::class, 'tiers_id')
                    ->orderBy('contact_principal', 'desc')
                    ->orderBy('nom');
    }

    /**
     * Relation avec la ville du tiers
     */
    public function ville(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Ville::class, 'ville_id');
    }

    /**
     * Relation avec la source du lead associée au tiers
     */
    public function sourceLead(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SourceLead::class, 'source_leads_id');
    }

    /**
     * Relation avec le secteur d'activité du tiers
     */
    public function secteurActivite(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(SecteurActiviteTiers::class, 'secteur_activite_id');
    }

    /**
     * Relation avec le compte comptable client (ex: 411xxx)
     */
    public function compteClient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_client_id');
    }

    /**
     * Relation avec le compte comptable fournisseur (ex: 401xxx)
     */
    public function compteFournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_fournisseur_id');
    }

    /**
     * Relation avec le compte comptable par défaut pour les clients (code 411)
     */
    public function compteDefautClient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_defaut_client_id');
    }

    /**
     * Relation avec le compte comptable par défaut pour les fournisseurs (code 401)
     */
    public function compteDefautFournisseur(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_defaut_fournisseur_id');
    }

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\Asnec\Comptabilite\App\Models\Entreprise::class, 'entreprise_id');
    }
}

