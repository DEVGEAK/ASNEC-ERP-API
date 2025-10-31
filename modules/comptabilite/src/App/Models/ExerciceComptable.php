<?php

namespace Asnec\Comptabilite\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Asnec\Users\App\Models\User;

class ExerciceComptable extends Model
{
    use HasFactory;

    protected $table = 'exercices_comptables';

    protected $fillable = [
        'entreprise_id',
        'numero_exercice',
        'code_exercice',
        'libelle',
        'date_debut',
        'date_fin',
        'duree_mois',
        'devise_id',
        'statut',
        'est_exercice_courant',
        'exercice_precedent_id',
        'date_reprise_soldes',
        'repris_par',
        'date_ouverture',
        'date_cloture',
        'ouvert_par',
        'cloture_par',
        'verrouille',
        'date_verrouillage',
        'commentaire',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'date_ouverture' => 'datetime',
        'date_cloture' => 'datetime',
        'date_verrouillage' => 'datetime',
        'date_reprise_soldes' => 'datetime',
        'est_exercice_courant' => 'boolean',
        'verrouille' => 'boolean',
        'duree_mois' => 'integer',
        'numero_exercice' => 'integer',
    ];

    /**
     * Relation avec l'entreprise
     */
    public function entreprise(): BelongsTo
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id');
    }

    /**
     * Relation avec la devise
     */
    public function devise(): BelongsTo
    {
        return $this->belongsTo(Devise::class, 'devise_id');
    }

    /**
     * Relation avec l'exercice précédent
     */
    public function exercicePrecedent(): BelongsTo
    {
        return $this->belongsTo(ExerciceComptable::class, 'exercice_precedent_id');
    }

    /**
     * Relation avec les exercices suivants
     */
    public function exercicesSuivants(): HasMany
    {
        return $this->hasMany(ExerciceComptable::class, 'exercice_precedent_id');
    }

    /**
     * Utilisateur ayant ouvert l'exercice
     */
    public function ouvertPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ouvert_par');
    }

    /**
     * Utilisateur ayant clôturé l'exercice
     */
    public function cloturePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cloture_par');
    }

    /**
     * Utilisateur ayant repris les soldes
     */
    public function reprisPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'repris_par');
    }

    /**
     * Scope pour obtenir l'exercice courant d'une entreprise
     */
    public function scopeExerciceCourant($query, $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId)
                     ->where('est_exercice_courant', true)
                     ->first();
    }

    /**
     * Scope pour les exercices ouverts
     */
    public function scopeOuverts($query)
    {
        return $query->where('statut', 'ouvert');
    }

    /**
     * Scope pour les exercices clôturés
     */
    public function scopeClotures($query)
    {
        return $query->where('statut', 'cloture');
    }
}

