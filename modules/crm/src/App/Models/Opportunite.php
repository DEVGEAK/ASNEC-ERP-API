<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Asnec\Users\App\Models\User;

class Opportunite extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code_opportunite',
        'nom_opportunite',
        'lead_id',
        'tiers_id',
        'source_leads_id',
        'secteur_activite_id',
        'taille',
        'interet',
        'categorie_opportunite_id',
        'date_creation',
        'date_conversion_lead',
        'date_cloture_prevue',
        'date_cloture_reelle',
        'etape_pipeline',
        'probabilite',
        'budget_estimatif',
        'budget_valide',
        'priorite',
        'score_priorite',
        'raison_perte_id',
        'raison_gagne_id',
        'competitor_choisi_id',
        'prochaine_action',
        'date_prochaine_action',
        'description',
        'telephone',
        'email',
        'nombre_activite_planifie',
        'nombre_activite_realise',
        'nombre_relance_planifie',
        'nombre_relance_realise',
        'nombre_proposition_effectuee',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'date_creation' => 'datetime',
        'date_conversion_lead' => 'datetime',
        'date_cloture_prevue' => 'date',
        'date_cloture_reelle' => 'date',
        'date_prochaine_action' => 'date',
        'probabilite' => 'decimal:2',
        'budget_estimatif' => 'decimal:2',
        'budget_valide' => 'decimal:2',
        'score_priorite' => 'integer',
        'raison_gagne_id' => 'integer',
        'nombre_activite_planifie' => 'integer',
        'nombre_activite_realise' => 'integer',
        'nombre_relance_planifie' => 'integer',
        'nombre_relance_realise' => 'integer',
        'nombre_proposition_effectuee' => 'integer',
    ];

    /**
     * Relation avec Lead
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    /**
     * Relation avec Tiers
     */
    public function tiers(): BelongsTo
    {
        return $this->belongsTo(Tiers::class, 'tiers_id');
    }

    /**
     * Relation avec Equipe
     */
    public function equipe(): BelongsTo
    {
        return $this->belongsTo(Equipe::class, 'equipe_id');
    }

    /**
     * Relation avec SourceLead
     */
    public function sourceLead(): BelongsTo
    {
        return $this->belongsTo(SourceLead::class, 'source_leads_id');
    }

    /**
     * Relation avec SecteurActiviteTiers
     */
    public function secteurActivite(): BelongsTo
    {
        return $this->belongsTo(SecteurActiviteTiers::class, 'secteur_activite_id');
    }

    /**
     * Relation avec CategorieOpportunite
     */
    public function categorieOpportunite(): BelongsTo
    {
        return $this->belongsTo(CategorieOpportunite::class, 'categorie_opportunite_id');
    }

    /**
     * Relation avec RaisonPerte
     */
    public function raisonPerte(): BelongsTo
    {
        return $this->belongsTo(RaisonPerte::class, 'raison_perte_id');
    }

    /**
     * Relation avec la raison de gain
     */
    public function raisonGagne(): BelongsTo
    {
        return $this->belongsTo(RaisonGagne::class, 'raison_gagne_id');
    }

    /**
     * Relation avec le concurrent choisi si perdu
     */
    public function competitorChoisi(): BelongsTo
    {
        return $this->belongsTo(Competitor::class, 'competitor_choisi_id');
    }

    /**
     * Relation many-to-many avec les concurrents
     */
    public function competitors(): BelongsToMany
    {
        return $this->belongsToMany(Competitor::class, 'opportunites_competitor', 'opportunite_id', 'competitor_id')
            ->withPivot([
                'date_identification',
                'phase_identification',
                'niveau_menace',
                'prix_concurrent',
                'avantages_concurrent',
                'nos_avantages',
                'statut',
                'notes'
            ])
            ->withTimestamps();
    }

    /**
     * Relation avec les activités CRM
     */
    public function activites(): HasMany
    {
        return $this->hasMany(ActiviteCrm::class, 'opportunite_id');
    }

    /**
     * Relation avec l'historique
     */
    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueOpportunite::class, 'opportunite_id')
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc'); // Tri secondaire pour garantir l'ordre
    }

    /**
     * Relation avec les contacts de l'opportunité
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(OpportuniteContact::class, 'opportunite_id');
    }

    /**
     * Audit - Créé par
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Audit - Modifié par
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope pour filtrer par étape du pipeline
     */
    public function scopeParEtape($query, string $etape)
    {
        return $query->where('etape_pipeline', $etape);
    }

    /**
     * Scope pour les opportunités gagnées
     */
    public function scopeGagnees($query)
    {
        return $query->where('etape_pipeline', 'GAGNE');
    }

    /**
     * Scope pour les opportunités perdues
     */
    public function scopePerdues($query)
    {
        return $query->where('etape_pipeline', 'PERDU');
    }

    /**
     * Scope pour les opportunités actives (ni gagnées ni perdues)
     */
    public function scopeActives($query)
    {
        return $query->whereNotIn('etape_pipeline', ['GAGNE', 'PERDU']);
    }

    /**
     * Calculer le budget pondéré par la probabilité
     */
    public function getBudgetPondereAttribute(): float
    {
        return $this->budget_estimatif * ($this->probabilite / 100);
    }

    /**
     * Durée du cycle de vente (en jours)
     */
    public function getDureeCycleAttribute(): ?int
    {
        if ($this->date_cloture_reelle) {
            return $this->date_creation->diffInDays($this->date_cloture_reelle);
        }
        return null;
    }

    /**
     * Écart entre date prévue et date réelle (en jours)
     * Positif = retard, Négatif = avance
     */
    public function getEcartDateAttribute(): ?int
    {
        if ($this->date_cloture_reelle) {
            return $this->date_cloture_prevue->diffInDays($this->date_cloture_reelle, false);
        }
        return null;
    }

    /**
     * Écart budgétaire (valide - estimatif)
     */
    public function getEcartBudgetAttribute(): ?float
    {
        if ($this->budget_valide) {
            return $this->budget_valide - $this->budget_estimatif;
        }
        return null;
    }

    /**
     * Taux de réalisation budgétaire (%)
     */
    public function getTauxRealisationAttribute(): ?float
    {
        if ($this->budget_valide && $this->budget_estimatif > 0) {
            return ($this->budget_valide / $this->budget_estimatif) * 100;
        }
        return null;
    }

    /**
     * Jours restants avant date clôture prévue
     */
    public function getJoursRestantsAttribute(): int
    {
        return now()->diffInDays($this->date_cloture_prevue, false);
    }

    /**
     * Statut d'urgence basé sur la date
     */
    public function getStatutUrgenceAttribute(): string
    {
        $joursRestants = $this->jours_restants;

        if ($joursRestants < 0) {
            return 'EN_RETARD';
        } elseif ($joursRestants <= 7) {
            return 'URGENT';
        } elseif ($joursRestants <= 30) {
            return 'ATTENTION';
        }

        return 'OK';
    }

    /**
     * Générer le code opportunité automatiquement
     */
    public static function boot()
    {
        parent::boot();

        static::creating(function ($opportunite) {
            if (empty($opportunite->code_opportunite)) {
                $opportunite->code_opportunite = self::generateCodeOpportunite();
            }
            if (empty($opportunite->date_creation)) {
                $opportunite->date_creation = now();
            }
        });
    }

    /**
     * Générer un code opportunité unique
     */
    private static function generateCodeOpportunite(): string
    {
        $year = date('Y');
        $lastOpportunite = self::withTrashed()
            ->where('code_opportunite', 'like', "OPP-{$year}-%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastOpportunite) {
            $lastNumber = (int) substr($lastOpportunite->code_opportunite, -5);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('OPP-%s-%05d', $year, $newNumber);
    }
}
