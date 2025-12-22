<?php

namespace Asnec\Comptabilite\App\Models;

use Asnec\Users\App\Models\User;
use Asnec\Crm\App\Models\Tiers;
use Asnec\Comptabilite\App\Models\AcompteImputation;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Paiement extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'paiements';

    protected $fillable = [
        'ref',
        'facture_id',
        'commande_id',
        'moyen_paiement_id',
        'date_paiement',
        'created_by',
        'tiers_id',
        'journal_id',
        'etat',
        'entreprise_id',
        'type',
        'type_paiement',
        'montant',
        'montant_impute',
        'montant_restant',
        'mode',
        'note',
        'updated_by',
    ];

    protected $casts = [
        'date_paiement' => 'datetime',
        'montant' => 'decimal:2',
        'montant_impute' => 'decimal:2',
        'montant_restant' => 'decimal:2',
        'etat' => 'string',
        'type' => 'string',
        'type_paiement' => 'string',
        'mode' => 'string',
    ];

    /**
     * Relation avec la facture
     */
    public function facture()
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    /**
     * Relation avec le moyen de paiement
     */
    public function moyenPaiement()
    {
        return $this->belongsTo(MoyenPaiement::class, 'moyen_paiement_id');
    }

    /**
     * Relation avec le tiers (client ou fournisseur)
     */
    public function tiers()
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec le journal comptable
     */
    public function journal()
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    /**
     * Relation avec l'entreprise
     */
    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec les prestations du paiement
     */
    public function paiementPrestations()
    {
        return $this->hasMany(PaiementPrestation::class, 'paiement_id');
    }

    /**
     * Relation avec l'utilisateur créateur
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relation avec l'utilisateur modificateur
     */
    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Relation avec la commande (si acompte sur commande)
     */
    public function commande()
    {
        return $this->belongsTo(\Asnec\Stocks\App\Models\Commande::class, 'commande_id');
    }

    /**
     * Relation avec les écritures comptables
     */
    public function ecrituresComptables()
    {
        return $this->hasMany(EcritureComptable::class, 'paiement_id');
    }
    
    /**
     * Relation avec les imputations d'acompte
     */
    public function acompteImputations()
    {
        return $this->hasMany(AcompteImputation::class, 'paiement_id');
    }

    /**
     * Scope pour les paiements entrants (clients)
     */
    public function scopeEntrants($query)
    {
        return $query->where('type', 'entrant');
    }

    /**
     * Scope pour les paiements sortants (fournisseurs)
     */
    public function scopeSortants($query)
    {
        return $query->where('type', 'sortant');
    }

    /**
     * Scope pour les paiements validés
     */
    public function scopeValides($query)
    {
        return $query->where('etat', 'valide');
    }
}

