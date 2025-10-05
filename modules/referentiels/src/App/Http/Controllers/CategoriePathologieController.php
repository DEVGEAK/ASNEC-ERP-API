<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreCategoriePathologieRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategoriePathologieRequest;
use Asnec\Referentiels\App\Services\CategoriePathologieService;
use Exception;

class CategoriePathologieController extends ApiResponse
{
    protected CategoriePathologieService $categoriePathologieService;

    public function __construct(CategoriePathologieService $categoriePathologieService)
    {
        $this->categoriePathologieService = $categoriePathologieService;
    }

    public function getAllCategoriePathologies()
    {
        try {
            $categoriePathologies = $this->categoriePathologieService->getAllCategoriePathologies();
            return $this->sendSuccessResponse("Liste des catégories de pathologies", $categoriePathologies);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCategoriePathologieById($id)
    {
        try {
            $categoriePathologie = $this->categoriePathologieService->getAllCategoriePathologies($id);
            return $this->sendSuccessResponse("Catégorie de pathologie trouvée", $categoriePathologie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createCategoriePathologie(StoreCategoriePathologieRequest $request)
    {
        try {
            $categoriePathologie = $this->categoriePathologieService->createCategoriePathologie($request->validated());
            return $this->sendSuccessResponse("Catégorie de pathologie créée", $categoriePathologie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategoriePathologie(UpdateCategoriePathologieRequest $request, $id)
    {
        try {
            $categoriePathologie = $this->categoriePathologieService->updateCategoriePathologie($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie de pathologie modifiée", $categoriePathologie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategoriePathologie($id)
    {
        try {
            $this->categoriePathologieService->deleteCategoriePathologie($id);
            return $this->sendSuccessResponse("Catégorie de pathologie supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
