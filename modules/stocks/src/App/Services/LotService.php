<?php

namespace Asnec\Stocks\App\Services;

use Asnec\Stocks\App\Models\LotArticle;
use Illuminate\Support\Collection;

class LotService
{
    public $relations = ['article'];

    /**
     * Get all lots articles by department id
     */
    public function getLotsByDepartmentId($departmentId)
    {
        $lots = LotArticle::where('entrepot_id', $departmentId)
            ->with($this->relations)
            ->get();

        // Group lots by article and integrate lots into article object
        $articlesWithLots = $lots->groupBy('article_id')
            ->map(function($articleLots) {
                $firstLot = $articleLots->first();
                $article = $firstLot->article;
                
                // Add lots directly to article object
                $article->lots = $articleLots->map(function($lot) {
                    return [
                        'id' => $lot->id,
                        'numero_lot' => $lot->numero_lot,
                        'quantite_physique' => $lot->quantite_physique,
                        'quantite_virtuelle' => $lot->quantite_virtuelle,
                        'quantite_disponible' => $lot->quantite_disponible,
                        'quantite_reservee' => $lot->quantite_reservee,
                        'prix_achat' => $lot->prix_achat,
                        'prix_vente' => $lot->prix_vente,
                        'date_fabrication' => $lot->date_fabrication,
                        'date_peremption' => $lot->date_peremption,
                        'created_at' => $lot->created_at,
                        'updated_at' => $lot->updated_at,
                    ];
                });
                
                // Add totals to article object
                $article->total_quantite_disponible = $articleLots->sum('quantite_disponible');
                $article->total_quantite_reservee = $articleLots->sum('quantite_reservee');
                $article->total_quantite_physique = $articleLots->sum('quantite_physique');
                
                return $article;
            })
            ->values();

        return $articlesWithLots;
    }
}