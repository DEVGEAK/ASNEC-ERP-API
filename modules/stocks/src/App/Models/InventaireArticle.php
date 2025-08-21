<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Article;
use Asnec\Users\App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventaireArticle extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'quantite_theorique' => 'decimal:2',
        'quantite_physique_comptee' => 'decimal:2',
        'ecart' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'valeur_ecart' => 'decimal:2',
        'counted_at' => 'datetime',
    ];

    // Relations
    public function inventaire(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Inventaire::class, 'inventaire_id');
    }

    public function article(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function lotArticle(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LotArticle::class, 'lot_article_id');
    }

    public function counted_by(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    // Scopes
    public function scopeByStatut($query, $statut)
    {
        return $query->where('statut_article', $statut);
    }

    public function scopeAvecEcart($query)
    {
        return $query->whereRaw('ABS(ecart) > 0');
    }

    public function scopeDeficit($query)
    {
        return $query->where('ecart', '<', 0);
    }

    public function scopeExcedent($query)
    {
        return $query->where('ecart', '>', 0);
    }

    public function scopeConforme($query)
    {
        return $query->where('statut_article', 'CONFORME');
    }

    public function scopeCompte($query)
    {
        return $query->where('statut_article', '!=', 'EN_ATTENTE');
    }

    public function scopeNonCompte($query)
    {
        return $query->where('statut_article', 'EN_ATTENTE');
    }

    // Méthodes utilitaires
    public function isCompte(): bool
    {
        return $this->statut_article !== 'EN_ATTENTE';
    }

    public function hasEcart(): bool
    {
        return abs($this->ecart) > 0;
    }

    public function isDeficit(): bool
    {
        return $this->ecart < 0;
    }

    public function isExcedent(): bool
    {
        return $this->ecart > 0;
    }

    public function isConforme(): bool
    {
        return $this->statut_article === 'CONFORME';
    }

    /**
     * Calcule et met à jour l'écart après saisie du comptage
     */
    public function calculerEcart(): void
    {
        if ($this->quantite_physique_comptee !== null) {
            $ecart = $this->quantite_physique_comptee - $this->quantite_theorique;
            $valeurEcart = $ecart * $this->prix_unitaire;
            
            // Déterminer le statut
            $statut = 'CONFORME';
            if ($ecart > 0) {
                $statut = 'EXCEDENT';
            } elseif ($ecart < 0) {
                $statut = 'DEFICIT';
            }

            $this->update([
                'ecart' => $ecart,
                'valeur_ecart' => $valeurEcart,
                'statut_article' => $statut,
                'counted_at' => now(),
            ]);
        }
    }

    /**
     * Marque l'article comme non compté
     */
    public function marquerNonCompte(): void
    {
        $this->update([
            'quantite_physique_comptee' => null,
            'ecart' => 0,
            'valeur_ecart' => 0,
            'statut_article' => 'NON_COMPTE',
            'counted_at' => now(),
        ]);
    }
}