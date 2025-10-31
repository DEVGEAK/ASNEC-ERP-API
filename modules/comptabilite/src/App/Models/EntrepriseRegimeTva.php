<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntrepriseRegimeTva extends Model
{
    use HasFactory;

    protected $table = 'entreprise_regime_tva';

    protected $fillable = [
        'entreprise_id',
        'regime_tva_id',
        'date_debut',
        'date_fin',
        'actif',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'actif' => 'boolean',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec le régime TVA
     */
    public function regimeTva(): BelongsTo
    {
        return $this->belongsTo(RegimeTva::class, 'regime_tva_id');
    }

    /**
     * Scope pour obtenir les régimes actifs
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour obtenir le régime actif à une date donnée
     */
    public function scopeActifADate($query, $date)
    {
        return $query->where('date_debut', '<=', $date)
            ->where(function ($q) use ($date) {
                $q->whereNull('date_fin')
                  ->orWhere('date_fin', '>=', $date);
            })
            ->where('actif', true);
    }

    /**
     * Scope par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Scope par régime
     */
    public function scopeByRegime($query, $regimeId)
    {
        return $query->where('regime_tva_id', $regimeId);
    }

    /**
     * Vérifie si le régime est actif aujourd'hui
     */
    public function estActifAujourdhui(): bool
    {
        $today = now()->toDateString();
        $dateDebut = $this->date_debut->toDateString();
        $dateFin = $this->date_fin ? $this->date_fin->toDateString() : null;

        return $this->actif
            && $dateDebut <= $today
            && ($dateFin === null || $dateFin >= $today);
    }
}
