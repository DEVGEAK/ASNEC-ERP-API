<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Asnec\Users\App\Models\User;

class TauxTva extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'taux_tva';

    protected $fillable = [
        'identifiant',
        'entreprise_id',
        'code',
        'libelle',
        'taux_pourcentage',
        'compte_tva_collectee_id',
        'compte_tva_deductible_id',
        'compte_tva_a_decaisser_id',
        'type_tva',
        'nature_tva',
        'description',
        'date_debut_validite',
        'date_fin_validite',
        'par_defaut',
        'actif',
        'ordre_affichage',
        'date_creation',
        'cree_par',
        'date_modification',
        'modifie_par',
    ];

    protected $casts = [
        'taux_pourcentage' => 'decimal:4',
        'date_debut_validite' => 'date',
        'date_fin_validite' => 'date',
        'par_defaut' => 'boolean',
        'actif' => 'boolean',
        'ordre_affichage' => 'integer',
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
     * Utilisateur créateur
     */
    public function createur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Utilisateur modificateur
     */
    public function modificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifie_par');
    }

    /**
     * Positions fiscales utilisant ce taux par défaut
     */
    public function positionsFiscales(): HasMany
    {
        return $this->hasMany(PositionFiscale::class, 'taux_tva_defaut_id');
    }

    /**
     * Lignes de déclarations TVA utilisant ce taux
     */
    public function lignesDeclarations(): HasMany
    {
        return $this->hasMany(LigneDeclarationTva::class, 'taux_tva_id');
    }

    /**
     * TVA factures utilisant ce taux
     */
    public function tvaFactures(): HasMany
    {
        return $this->hasMany(TvaFacture::class, 'taux_tva_id');
    }

    /**
     * Scope pour obtenir les taux actifs
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour obtenir les taux valides à une date donnée
     */
    public function scopeValideAujourdhui($query)
    {
        $today = now()->toDateString();
        return $query->where('date_debut_validite', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('date_fin_validite')
                  ->orWhere('date_fin_validite', '>=', $today);
            });
    }

    /**
     * Scope pour obtenir le taux par défaut
     */
    public function scopeParDefaut($query)
    {
        return $query->where('par_defaut', true);
    }

    /**
     * Scope par type de TVA
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type_tva', $type);
    }

    /**
     * Scope par entreprise
     */
    public function scopeByEntreprise($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    /**
     * Vérifie si le taux est valide aujourd'hui
     */
    public function estValideAujourdhui(): bool
    {
        $today = now()->toDateString();
        $dateDebut = $this->date_debut_validite->toDateString();
        $dateFin = $this->date_fin_validite ? $this->date_fin_validite->toDateString() : null;

        return $dateDebut <= $today && ($dateFin === null || $dateFin >= $today);
    }
}
