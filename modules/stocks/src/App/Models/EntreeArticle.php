<?php

namespace Asnec\Stocks\App\Models;

use Asnec\Referentiels\App\Models\Article;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntreeArticle extends Model
{
    use HasFactory;

    protected $table = 'entree_articles';
    
    protected $guarded = [];

    protected $casts = [
        'quantite' => 'decimal:2',
        'prix_unitaire_ht' => 'decimal:2',
        'prix_unitaire_ttc' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'date_peremption' => 'date',
        'date_fabrication' => 'date',
    ];

    public function entree(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Entree::class, 'entree_id');
    }

    public function article(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'lot_article_id');
    }

    public function lotArticle(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Article::class, 'lot_article_id');
    }

    /**
     * Calculer le montant total HT de cette ligne
     */
    public function getMontantHtAttribute(): float
    {
        return $this->quantite * $this->prix_unitaire_ht;
    }

    /**
     * Calculer le montant total TTC de cette ligne
     */
    public function getMontantTtcAttribute(): float
    {
        return $this->quantite * $this->prix_unitaire_ttc;
    }

    /**
     * Calculer le montant de TVA de cette ligne
     */
    public function getMontantTvaAttribute(): float
    {
        return $this->montant_ttc - $this->montant_ht;
    }
}