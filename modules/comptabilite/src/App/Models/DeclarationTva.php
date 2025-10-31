<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Asnec\Users\App\Models\User;

class DeclarationTva extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'declarations_tva';

    protected $fillable = [
        'identifiant',
        'numero_declaration',
        'entreprise_id',
        'exercice_id',
        'regime_tva_id',
        'periode_debut',
        'periode_fin',
        'type_declaration',
        'tva_collectee',
        'tva_deductible',
        'tva_a_payer',
        'credit_tva_anterieur',
        'credit_tva_reporte',
        'statut',
        'date_declaration',
        'date_limite_depot',
        'date_limite_paiement',
        'date_teledeclaration',
        'date_paiement',
        'reference_teledeclaration',
        'fichier_declaration',
        'mode_paiement',
        'reference_paiement',
        'ecriture_comptable_id',
        'commentaires',
        'date_creation',
        'preparee_par',
        'validee_par',
        'date_modification',
        'modifie_par',
    ];

    protected $casts = [
        'periode_debut' => 'date',
        'periode_fin' => 'date',
        'tva_collectee' => 'decimal:2',
        'tva_deductible' => 'decimal:2',
        'tva_a_payer' => 'decimal:2',
        'credit_tva_anterieur' => 'decimal:2',
        'credit_tva_reporte' => 'decimal:2',
        'date_declaration' => 'date',
        'date_limite_depot' => 'date',
        'date_limite_paiement' => 'date',
        'date_teledeclaration' => 'datetime',
        'date_paiement' => 'date',
        'date_creation' => 'datetime',
        'date_modification' => 'datetime',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec l'exercice comptable
     */
    public function exercice(): BelongsTo
    {
        return $this->belongsTo(ExerciceComptable::class, 'exercice_id');
    }

    /**
     * Relation avec le régime TVA
     */
    public function regimeTva(): BelongsTo
    {
        return $this->belongsTo(RegimeTva::class, 'regime_tva_id');
    }

    /**
     * Lignes de la déclaration
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneDeclarationTva::class, 'declaration_tva_id');
    }

    /**
     * Utilisateur préparateur
     */
    public function preparateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preparee_par');
    }

    /**
     * Utilisateur validateur
     */
    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validee_par');
    }

    /**
     * Utilisateur modificateur
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }

    /**
     * Scope par statut
     */
    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut', $statut);
    }

    /**
     * Scope pour les brouillons
     */
    public function scopeBrouillon($query)
    {
        return $query->where('statut', 'brouillon');
    }

    /**
     * Scope pour les déclarations validées
     */
    public function scopeValidee($query)
    {
        return $query->where('statut', 'validee');
    }

    /**
     * Scope pour les déclarations télédéclarées
     */
    public function scopeTeledeclaree($query)
    {
        return $query->where('statut', 'teledeclaree');
    }

    /**
     * Scope pour les déclarations payées
     */
    public function scopePayee($query)
    {
        return $query->where('statut', 'payee');
    }

    /**
     * Scope par période
     */
    public function scopeByPeriode($query, $debut, $fin)
    {
        return $query->where('periode_debut', '>=', $debut)
            ->where('periode_fin', '<=', $fin);
    }

    /**
     * Scope par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Scope par exercice
     */
    public function scopeByExercice($query, $exerciceId)
    {
        return $query->where('exercice_id', $exerciceId);
    }

    /**
     * Calcule le montant de TVA à payer
     */
    public function calculerTvaAPayer(): float
    {
        $montant = $this->tva_collectee - $this->tva_deductible + $this->credit_tva_anterieur;

        if ($montant < 0) {
            $this->credit_tva_reporte = abs($montant);
            return 0;
        }

        $this->credit_tva_reporte = 0;
        return $montant;
    }

    /**
     * Vérifie si la déclaration peut être modifiée
     */
    public function peutEtreModifiee(): bool
    {
        return in_array($this->statut, ['brouillon', 'validee']);
    }

    /**
     * Vérifie si la déclaration peut être supprimée
     */
    public function peutEtreSupprimee(): bool
    {
        return in_array($this->statut, ['brouillon']);
    }

    /**
     * Vérifie si la déclaration est en retard
     */
    public function estEnRetard(): bool
    {
        if ($this->statut === 'payee' || $this->date_limite_paiement === null) {
            return false;
        }
        return now()->gt($this->date_limite_paiement);
    }
}
