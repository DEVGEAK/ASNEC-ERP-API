<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opportunite extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code_opportunite',
        'nom_opportunite',
        'lead_id',
        'tiers_id',
        'type_opportunite',
        'date_creation',
        'date_cloture_prevue',
        'date_cloture_reelle',
        'etape_pipeline',
        'probabilite',
        'montant_previsionnel',
        'montant_final',
        'priorite',
        'score_priorite',
        'motif_perte',
        'competitor_choisi_id',
        'prochaine_action',
        'date_prochaine_action',
        'budget_confirme',
        'description',
    ];

    protected $casts = [
        'date_creation' => 'datetime',
        'date_cloture_prevue' => 'date',
        'date_cloture_reelle' => 'date',
        'date_prochaine_action' => 'date',
        'probabilite' => 'decimal:2',
        'montant_previsionnel' => 'decimal:2',
        'montant_final' => 'decimal:2',
        'budget_confirme' => 'boolean',
        'score_priorite' => 'integer',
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
        return $this->hasMany(HistoriqueOpportunite::class, 'opportunite_id')->orderBy('created_at', 'desc');
    }

    /**
     * Relation avec les contacts de l'opportunité
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(OpportuniteContact::class, 'opportunite_id');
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
     * Calculer le montant pondéré par la probabilité
     */
    public function getMontantPondereAttribute(): float
    {
        return $this->montant_previsionnel * ($this->probabilite / 100);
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
