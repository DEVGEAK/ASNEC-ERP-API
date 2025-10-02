<?php

namespace Asnec\Referentiels\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TableauInterpretation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'tableaux_interpretation';

    protected $fillable = [
        'parametre_id',
        'nom_tableau',
        'critere_ligne',
        'critere_colonne',
        'donnees',
        'actif'
    ];

    protected $casts = [
        'donnees' => 'json',
        'actif' => 'boolean'
    ];

    /**
     * Relations
     */
    public function parametreAnalyse(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ParametreAnalyse::class, 'parametre_id');
    }

    /**
     * Scopes
     */
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeByParametre($query, $parametreId)
    {
        return $query->where('parametre_id', $parametreId);
    }

    /**
     * Accesseurs
     */
    public function getNombreEntrees(): int
    {
        if (!$this->donnees || !is_array($this->donnees)) {
            return 0;
        }

        return count($this->donnees);
    }

    public function getTableauFormate(): array
    {
        if (!$this->donnees || !is_array($this->donnees)) {
            return [];
        }

        return $this->donnees;
    }

    /**
     * Méthodes utilitaires
     */
    public function interpreterValeur($valeurLigne, $valeurColonne): ?array
    {
        $tableau = $this->getTableauFormate();

        foreach ($tableau as $entree) {
            if (isset($entree[$this->critere_ligne]) && isset($entree[$this->critere_colonne])) {
                // Logique d'interprétation basée sur les critères
                if ($this->matchCritere($entree[$this->critere_ligne], $valeurLigne) &&
                    $this->matchCritere($entree[$this->critere_colonne], $valeurColonne)) {
                    return $entree;
                }
            }
        }

        return null;
    }

    private function matchCritere($critereTableau, $valeurCherchee): bool
    {
        // Implémentation simple - peut être étendue pour des critères plus complexes
        if (is_numeric($critereTableau) && is_numeric($valeurCherchee)) {
            return (float)$critereTableau === (float)$valeurCherchee;
        }

        return (string)$critereTableau === (string)$valeurCherchee;
    }
}