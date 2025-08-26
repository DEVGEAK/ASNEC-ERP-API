<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Stocks\App\Services\LotService;
use Exception;
use Illuminate\Http\JsonResponse;

class LotController extends Controller
{
    protected $lotService;

    public function __construct(LotService $lotService)
    {
        $this->lotService = $lotService;
    }

    /**
     * Obtenir tous les lots d'articles d'un entrepôt
     *
     * @param int $entrepotId
     * @return JsonResponse
     */
    public function getLotsByEntrepot(int $entrepotId): JsonResponse
    {
        try {
            $lots = $this->lotService->getLotsByDepartmentId($entrepotId);

            return response()->json([
                'status' => true,
                'msg' => 'Lots de l\'entrepôt récupérés avec succès',
                'data' => $lots
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des lots',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}