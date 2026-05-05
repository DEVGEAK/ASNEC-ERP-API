<?php

namespace Asnec\Projet\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Projet extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'projets';

    protected $fillable = [
        'entreprise_id',
        'parent_id',
        'tiers_id',
        'facture_id',
        'opportunite_id',
        'created_by',
        'chef_projet_id',
        'type',
        'code',
        'nom',
        'description',
        'statut',
        'priorite',
        'visibilite',
        'date_debut_prevue',
        'date_fin_prevue',
        'date_debut_reelle',
        'date_fin_reelle',
        'budget_estime',
        'budget_consomme',
        'avancement',
        'couleur',
        'est_publique',
        'archived_at',
    ];

    protected $casts = [
        'budget_estime'    => 'decimal:2',
        'budget_consomme'  => 'decimal:2',
        'avancement'       => 'integer',
        'est_publique'     => 'boolean',
        'date_debut_prevue'  => 'date',
        'date_fin_prevue'    => 'date',
        'date_debut_reelle'  => 'date',
        'date_fin_reelle'    => 'date',
        'archived_at'        => 'datetime',
    ];

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeProjetsRacine($query)
    {
        return $query->where('type', 'projet');
    }

    public function scopeFeuillesDeRoute($query)
    {
        return $query->where('type', 'feuille_route');
    }

    public function scopeActifs($query)
    {
        return $query->where('statut', 'actif');
    }

    public function scopeNonArchives($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeParEntreprise($query, int $entrepriseId)
    {
        return $query->where('entreprise_id', $entrepriseId);
    }

    // ── Relations self-référence ──────────────────────────────────────────────

    public function parent()
    {
        return $this->belongsTo(Projet::class, 'parent_id');
    }

    public function feuillesDeRoute()
    {
        return $this->hasMany(Projet::class, 'parent_id')->where('type', 'feuille_route');
    }

    // ── Relations principales ─────────────────────────────────────────────────

    public function membres()
    {
        return $this->hasMany(ProjetMembre::class, 'projet_id');
    }

    public function phases()
    {
        return $this->hasMany(Phase::class, 'projet_id')->orderBy('ordre');
    }

    public function jalons()
    {
        return $this->hasMany(Jalon::class, 'projet_id');
    }

    public function taches()
    {
        return $this->hasMany(Tache::class, 'projet_id');
    }

    public function etiquettes()
    {
        return $this->hasMany(ProjetEtiquette::class, 'projet_id');
    }

    public function projetEquipeAgents()
    {
        return $this->hasMany(ProjetEquipeAgent::class, 'projet_id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function estProjet(): bool
    {
        return $this->type === 'projet';
    }

    public function estFeuilleDeRoute(): bool
    {
        return $this->type === 'feuille_route';
    }

    public function estArchive(): bool
    {
        return !is_null($this->archived_at);
    }
}
