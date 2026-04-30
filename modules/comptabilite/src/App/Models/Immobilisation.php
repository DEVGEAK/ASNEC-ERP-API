<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Immobilisation extends Model
{
    protected $table = 'immobilisations';

    protected $fillable = [
        'entreprise_id',
        'reference',
        'libelle',
        'description',
        'categorie',
        'date_acquisition',
        'date_mise_en_service',
        'valeur_brute',
        'taux_amortissement',
        'duree_amortissement_ans',
        'methode_amortissement',
        'compte_immobilisation_id',
        'compte_amortissement_id',
        'compte_charge_id',
        'journal_id',
        'exercice_id',
        'statut',
        'valeur_residuelle',
        'created_by',
    ];

    protected $casts = [
        'date_acquisition' => 'date',
        'date_mise_en_service' => 'date',
        'valeur_brute' => 'decimal:2',
        'taux_amortissement' => 'decimal:2',
        'valeur_residuelle' => 'decimal:2',
    ];

    public function amortissements(): HasMany
    {
        return $this->hasMany(Amortissement::class, 'immobilisation_id');
    }

    public function compteImmobilisation(): BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_immobilisation_id');
    }

    public function compteAmortissement(): BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_amortissement_id');
    }

    public function compteCharge(): BelongsTo
    {
        return $this->belongsTo(PlanComptableInstance::class, 'compte_charge_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(JournalComptable::class, 'journal_id');
    }

    /**
     * Valeur nette comptable = valeur_brute - cumul des amortissements validés
     */
    public function getVncAttribute(): float
    {
        $cumul = $this->amortissements()->where('statut', 'valide')->sum('montant_amortissement');
        return max(0, (float) $this->valeur_brute - (float) $cumul);
    }

    /**
     * Dotation annuelle linéaire
     */
    public function getDotationAnnuelleAttribute(): float
    {
        if ($this->duree_amortissement_ans > 0) {
            return round((float) $this->valeur_brute / $this->duree_amortissement_ans, 2);
        }
        if ($this->taux_amortissement > 0) {
            return round((float) $this->valeur_brute * (float) $this->taux_amortissement / 100, 2);
        }
        return 0;
    }
}
