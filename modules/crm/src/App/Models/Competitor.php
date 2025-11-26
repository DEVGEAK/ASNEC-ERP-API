<?php

namespace Asnec\Crm\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Asnec\Users\App\Models\User;

class Competitor extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nom_concurrent',
        'site_web',
        'prix_moyen',
        'forces',
        'faiblesses',
        'niveau_menace',
        'victoires_total',
        'defaites_total',
        'taux_victoire',
        'montant_perdu_total',
        'argumentaire_contre',
        'dernier_benchmark',
        'actif',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'prix_moyen' => 'decimal:2',
        'victoires_total' => 'integer',
        'defaites_total' => 'integer',
        'taux_victoire' => 'decimal:2',
        'montant_perdu_total' => 'decimal:2',
        'dernier_benchmark' => 'date',
        'actif' => 'boolean',
    ];

    /**
     * Relation many-to-many avec les opportunités
     */
    public function opportunites(): BelongsToMany
    {
        return $this->belongsToMany(Opportunite::class, 'opportunites_competitor', 'competitor_id', 'opportunite_id')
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
     * Opportunités où ce concurrent a gagné
     */
    public function opportunitesGagnees(): HasMany
    {
        return $this->hasMany(Opportunite::class, 'competitor_choisi_id')
            ->where('etape_pipeline', 'PERDU');
    }

    /**
     * Scope pour les concurrents actifs
     */
    public function scopeActifs($query)
    {
        return $query->where('actif', true);
    }

    /**
     * Scope pour les concurrents par niveau de menace
     */
    public function scopeParMenace($query, string $menace)
    {
        return $query->where('niveau_menace', $menace);
    }

    /**
     * Calculer le taux de victoire du concurrent
     */
    public function calculerTauxVictoire(): void
    {
        $total = $this->victoires_total + $this->defaites_total;
        
        if ($total > 0) {
            $this->taux_victoire = ($this->victoires_total / $total) * 100;
        } else {
            $this->taux_victoire = 0;
        }
    }

    /**
     * Incrémenter victoires
     */
    public function incrementerVictoires(float $montantPerdu = 0): void
    {
        $this->increment('victoires_total');
        if ($montantPerdu > 0) {
            $this->increment('montant_perdu_total', $montantPerdu);
        }
        $this->calculerTauxVictoire();
        $this->save();
    }

    /**
     * Incrémenter défaites
     */
    public function incrementerDefaites(): void
    {
        $this->increment('defaites_total');
        $this->calculerTauxVictoire();
        $this->save();
    }

    /**
     * Obtenir le badge de couleur selon le niveau de menace
     */
    public function getCouleurMenaceAttribute(): string
    {
        return match($this->niveau_menace) {
            'Faible' => 'green',
            'Moyen' => 'yellow',
            'Élevé' => 'orange',
            'Très élevé' => 'red',
            default => 'gray',
        };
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
}

