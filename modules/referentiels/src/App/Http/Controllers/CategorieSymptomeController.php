<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreCategorieSymptomeRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategorieSymptomeRequest;
use Asnec\Referentiels\App\Services\CategorieSymptomeService;
use Exception;

class CategorieSymptomeController extends ApiResponse
{
    protected CategorieSymptomeService $categorieSymptomeService;

    public function __construct(CategorieSymptomeService $categorieSymptomeService)
    {
        $this->categorieSymptomeService = $categorieSymptomeService;
    }

    public function getAllCategorieSymptomes()
    {
        try {
            $categorieSymptomes = $this->categorieSymptomeService->getAllCategorieSymptomes();
            return $this->sendSuccessResponse("Liste des catégories de symptômes", $categorieSymptomes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCategorieSymptomeById($id)
    {
        try {
            $categorieSymptome = $this->categorieSymptomeService->getAllCategorieSymptomes($id);
            return $this->sendSuccessResponse("Catégorie de symptôme trouvée", $categorieSymptome);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createCategorieSymptome(StoreCategorieSymptomeRequest $request)
    {
        try {
            $categorieSymptome = $this->categorieSymptomeService->createCategorieSymptome($request->validated());
            return $this->sendSuccessResponse("Catégorie de symptôme créée", $categorieSymptome);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategorieSymptome(UpdateCategorieSymptomeRequest $request, $id)
    {
        try {
            $categorieSymptome = $this->categorieSymptomeService->updateCategorieSymptome($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie de symptôme modifiée", $categorieSymptome);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategorieSymptome($id)
    {
        try {
            $this->categorieSymptomeService->deleteCategorieSymptome($id);
            return $this->sendSuccessResponse("Catégorie de symptôme supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
