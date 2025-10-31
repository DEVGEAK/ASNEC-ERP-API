<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TvaFacture extends Model
{
    use HasFactory;

    protected $table = 'tva_factures';

    protected $fillable = [
        'facture_id',
        'ligne_facture_id',
        'taux_tva_id',
        'montant_base_ht',
        'montant_tva',
        'taux_applique',
        'sens',
    ];

    protected $casts = [
        'montant_base_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'taux_applique' => 'decimal:4',
    ];

    /**
     * Relation avec le taux de TVA
     */
    public function tauxTva(): BelongsTo
    {
        return $this->belongsTo(TauxTva::class, 'taux_tva_id');
    }

    /**
     * Scope par facture
     */
    public function scopeByFacture($query, $factureId)
    {
        return $query->where('facture_id', $factureId);
    }

    /**
     * Scope par ligne de facture
     */
    public function scopeByLigneFacture($query, $ligneFactureId)
    {
        return $query->where('ligne_facture_id', $ligneFactureId);
    }

    /**
     * Scope pour TVA collectée
     */
    public function scopeCollectee($query)
    {
        return $query->where('sens', 'collectee');
    }

    /**
     * Scope pour TVA déductible
     */
    public function scopeDeductible($query)
    {
        return $query->where('sens', 'deductible');
    }

    /**
     * Scope par sens
     */
    public function scopeBySens($query, $sens)
    {
        return $query->where('sens', $sens);
    }

    /**
     * Vérifie la cohérence du calcul TVA
     */
    public function verifierCalcul(): bool
    {
        $tvaCalculee = $this->montant_base_ht * ($this->taux_applique / 100);
        $difference = abs($tvaCalculee - $this->montant_tva);

        // Tolérance de 0.01 pour les arrondis
        return $difference < 0.01;
    }

    /**
     * Recalcule le montant de TVA
     */
    public function recalculerMontantTva(): float
    {
        return $this->montant_base_ht * ($this->taux_applique / 100);
    }
}
