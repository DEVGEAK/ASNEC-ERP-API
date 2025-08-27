<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Article;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SortieArticle extends Model
{
    use HasFactory;

    protected $table = 'sortie_articles';
    
    protected $fillable = [
        'sortie_id',
        'article_id',
        'quantite_sortie',
        'prix_unitaire',
        'prix_total',
        'observations',
    ];

    protected $casts = [
        'quantite_sortie' => 'decimal:2',
        'prix_unitaire' => 'decimal:2',
        'prix_total' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::saving(function ($model) {
            // Calculer automatiquement le prix total
            $model->prix_total = $model->quantite_sortie * $model->prix_unitaire;
        });
    }

    // Relations
    public function sortie(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Sortie::class, 'sortie_id');
    }

    public function article(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    // Méthodes utilitaires
    public function getPrixTotalAttribute(): float
    {
        return $this->quantite_sortie * $this->prix_unitaire;
    }

    /**
     * Vérifier si la quantité demandée est disponible en stock (gestion multi-lots)
     */
    public function checkStockDisponible(): bool
    {
        $stockTotalDisponible = LotArticle::where('article_id', $this->article_id)
            ->where('entrepot_id', $this->sortie->id_entrepot_origine)
            ->where('quantite_disponible', '>', 0)
            ->sum('quantite_disponible');
            
        return $stockTotalDisponible >= $this->quantite_sortie;
    }

    /**
     * Obtenir le stock total disponible pour cet article dans l'entrepôt d'origine (tous lots confondus)
     */
    public function getStockDisponible(): float
    {
        return LotArticle::where('article_id', $this->article_id)
            ->where('entrepot_id', $this->sortie->id_entrepot_origine)
            ->where('quantite_disponible', '>', 0)
            ->sum('quantite_disponible');
    }

    /**
     * Obtenir le prix de vente suggéré depuis le lot
     */
    public function getPrixVenteSuggere(): float
    {
        $lot = LotArticle::where('article_id', $this->article_id)
            ->where('entrepot_id', $this->sortie->id_entrepot_origine)
            ->first();
            
        return $lot ? $lot->prix_vente : 0;
    }
}