<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Exception;
use Illuminate\Http\Request;

class CategoriePrestationController extends ApiResponse
{
    /**
     * Récupère toutes les catégories de prestations de type ARTICLE
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCategoriesByTypeArticle(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = CategoriePrestation::where('type', 'ARTICLE')
                ->with([
                    'prestations',
                    'taxes',
                    'compteStockPlanComptable',
                    'compteVariationStockPlanComptable',
                    'compteVentePlanComptable',
                    'compteAchatPlanComptable'
                ])
                ->get();
            
            return $this->sendSuccessResponse("Catégories de type ARTICLE", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupère toutes les catégories de prestations de type SERVICE
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCategoriesByTypeService(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = CategoriePrestation::where('type', 'SERVICE')
                ->with([
                    'prestations',
                    'taxes',
                    'compteStockPlanComptable',
                    'compteVariationStockPlanComptable',
                    'compteVentePlanComptable',
                    'compteAchatPlanComptable'
                ])
                ->get();
            
            return $this->sendSuccessResponse("Catégories de type SERVICE", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

