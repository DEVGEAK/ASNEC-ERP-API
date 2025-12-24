<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Stocks\App\Services\PrestationService;
use Exception;
use Illuminate\Http\Request;

class ServiceController extends ApiResponse
{
    protected PrestationService $prestationService;

    public function __construct(PrestationService $prestationService)
    {
        $this->prestationService = $prestationService;
    }

    /**
     * Récupère toutes les prestations de type SERVICE
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Retourner les prestations de type SERVICE uniquement via PrestationService
            $prestations = $this->prestationService->getPrestationsByTypeService();
            
            return $this->sendSuccessResponse("Prestations de type SERVICE", $prestations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

