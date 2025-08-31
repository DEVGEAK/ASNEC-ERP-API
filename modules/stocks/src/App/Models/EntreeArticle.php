<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Article;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntreeArticle extends Model
{
    use HasFactory;

    protected $table = 'entree_articles';
    
    protected $fillable = [
        'entree_id',
        'article_id',
        'quantite_recu',
        'quantite_restant',
        'prix_achat',
        'prix_vente',
        'date_peremption',
        'date_fabrication',
    ];

    protected $casts = [
        'quantite_recu' => 'decimal:2',
        'quantite_restant' => 'decimal:2',
        'prix_achat' => 'decimal:2',
        'prix_vente' => 'decimal:2',
        'date_peremption' => 'date',
        'date_fabrication' => 'date',
    ];

    public function entree(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Entree::class, 'entree_id');
    }

    public function article(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    public function lots(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(LotArticle::class, 'entree_article_id');
    }

    /**
     * Vérifier si la quantité a été complètement utilisée
     */
    public function isCompletelyUsed(): bool
    {
        return $this->quantite_restant <= 0;
    }

    /**
     * Utiliser une partie de la quantité restante
     */
    public function useQuantity(float $quantiteUtilisee): void
    {
        if ($quantiteUtilisee > $this->quantite_restant) {
            throw new \Exception('Quantité à utiliser supérieure à la quantité restante');
        }
        
        $this->update([
            'quantite_restant' => $this->quantite_restant - $quantiteUtilisee
        ]);
    }
}