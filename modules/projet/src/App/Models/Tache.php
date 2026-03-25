<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tache extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'taches';

    protected $fillable = [
        'projet_id',
        'phase_id',
        'parent_tache_id',
        'created_by',
        'titre',
        'description',
        'statut',
        'priorite',
        'date_debut',
        'date_echeance',
        'duree_estimee',
        'duree_reelle',
        'ordre',
        'completed_at',
    ];

    protected $casts = [
        'date_debut'    => 'date',
        'date_echeance' => 'date',
        'duree_estimee' => 'integer',
        'duree_reelle'  => 'integer',
        'ordre'         => 'integer',
        'completed_at'  => 'datetime',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeRacines($query)
    {
        return $query->whereNull('parent_tache_id');
    }

    public function scopeParStatut($query, string $statut)
    {
        return $query->where('statut', $statut);
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeTerminees($query)
    {
        return $query->where('statut', 'terminee');
    }

    public function scopeEnRetard($query)
    {
        return $query->where('statut', '!=', 'terminee')
                     ->whereNotNull('date_echeance')
                     ->where('date_echeance', '<', now());
    }

    public function scopeAssigneesA($query, int $userId)
    {
        return $query->whereHas('assignations', fn($q) => $q->where('user_id', $userId));
    }

    // ── Relations self-référence ──────────────────────────────────────────────

    public function parent()
    {
        return $this->belongsTo(Tache::class, 'parent_tache_id');
    }

    public function sousTaches()
    {
        return $this->hasMany(Tache::class, 'parent_tache_id');
    }

    // ── Relations principales ─────────────────────────────────────────────────

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'projet_id');
    }

    public function phase()
    {
        return $this->belongsTo(Phase::class, 'phase_id');
    }

    public function assignations()
    {
        return $this->hasMany(TacheAssignation::class, 'tache_id');
    }

    public function dependances()
    {
        return $this->hasMany(TacheDependance::class, 'tache_id');
    }

    public function predecesseurs()
    {
        return $this->hasMany(TacheDependance::class, 'tache_predecesseur_id');
    }

    public function commentaires()
    {
        return $this->hasMany(TacheCommentaire::class, 'tache_id')->whereNull('parent_commentaire_id')->orderBy('created_at');
    }

    public function fichiers()
    {
        return $this->hasMany(TacheFichier::class, 'tache_id');
    }

    public function etiquettes()
    {
        return $this->belongsToMany(ProjetEtiquette::class, 'tache_etiquettes', 'tache_id', 'etiquette_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function estTerminee(): bool
    {
        return $this->statut === 'terminee';
    }

    public function estEnRetard(): bool
    {
        return !$this->estTerminee()
            && $this->date_echeance
            && $this->date_echeance->isPast();
    }

    public function estSousTache(): bool
    {
        return !is_null($this->parent_tache_id);
    }
}
