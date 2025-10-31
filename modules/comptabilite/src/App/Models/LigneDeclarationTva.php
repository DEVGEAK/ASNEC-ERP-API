<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneDeclarationTva extends Model
{
    use HasFactory;

    protected $table = 'lignes_declarations_tva';

    protected $fillable = [
        'declaration_tva_id',
        'numero_ligne',
        'code_rubrique',
        'libelle_rubrique',
        'type_ligne',
        'taux_tva_id',
        'compte_comptable_id',
        'base_ht',
        'montant_tva',
        'commentaire',
    ];

    protected $casts = [
        'numero_ligne' => 'integer',
        'base_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
    ];

    /**
     * Relation avec la déclaration TVA
     */
    public function declaration(): BelongsTo
    {
        return $this->belongsTo(DeclarationTva::class, 'declaration_tva_id');
    }

    /**
     * Relation avec le taux de TVA
     */
    public function tauxTva(): BelongsTo
    {
        return $this->belongsTo(TauxTva::class, 'taux_tva_id');
    }

    /**
     * Scope par type de ligne
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_ligne', $type);
    }

    /**
     * Scope pour les lignes de TVA collectée
     */
    public function scopeCollectee($query)
    {
        return $query->where('type_ligne', 'collectee');
    }

    /**
     * Scope pour les lignes de TVA déductible
     */
    public function scopeDeductible($query)
    {
        return $query->where('type_ligne', 'deductible');
    }

    /**
     * Scope par déclaration
     */
    public function scopeByDeclaration($query, $declarationId)
    {
        return $query->where('declaration_tva_id', $declarationId);
    }

    /**
     * Calcule le taux de TVA à partir de la base et du montant
     */
    public function calculerTaux(): ?float
    {
        if ($this->base_ht && $this->base_ht > 0) {
            return ($this->montant_tva / $this->base_ht) * 100;
        }

        return null;
    }
}
