<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegimeTva extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'regimes_tva';

    protected $fillable = [
        'identifiant',
        'code_regime',
        'libelle',
        'description',
        'periodicite_declaration',
        'seuil_ca_minimum',
        'seuil_ca_maximum',
        'obligation_facturation',
        'obligation_declaration',
        'delai_paiement_jours',
        'actif',
    ];

    protected $casts = [
        'seuil_ca_minimum' => 'decimal:2',
        'seuil_ca_maximum' => 'decimal:2',
        'delai_paiement_jours' => 'integer',
        'actif' => 'boolean',
    ];

    /**
     * Entreprises ayant ce régime TVA
     */
    public function entreprises(): BelongsToMany
    {
        return $this->belongsToMany(Entreprise::class, 'entreprise_regime_tva')
            ->withPivot(['date_debut', 'date_fin', 'actif'])
            ->withTimestamps();
    }

    /**
     * Déclarations TVA pour ce régime
     */
    public function declarations(): HasMany
    {
        return $this->hasMany(DeclarationTva::class, 'regime_tva_id');
    }

    /**
     * Scope pour obtenir les régimes actifs
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour obtenir par code
     */
    public function scopeByCode($query, $code)
    {
        return $query->where('code_regime', $code);
    }

    /**
     * Scope pour obtenir par périodicité
     */
    public function scopeByPeriodicite($query, $periodicite)
    {
        return $query->where('periodicite_declaration', $periodicite);
    }
}
