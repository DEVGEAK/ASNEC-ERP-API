<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreCategoriePlainteRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategoriePlainteRequest;
use Asnec\Referentiels\App\Services\CategoriePlainteService;
use Exception;

class CategoriePlainteController extends ApiResponse
{
    protected CategoriePlainteService $categoriePlainteService;

    public function __construct(CategoriePlainteService $categoriePlainteService)
    {
        $this->categoriePlainteService = $categoriePlainteService;
    }

    public function getAllCategoriePlaintes()
    {
        try {
            $categoriePlaintes = $this->categoriePlainteService->getAllCategoriePlaintes();
            return $this->sendSuccessResponse("Liste des catégories de plaintes", $categoriePlaintes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCategoriePlainteById($id)
    {
        try {
            $categoriePlainte = $this->categoriePlainteService->getAllCategoriePlaintes($id);
            return $this->sendSuccessResponse("Catégorie de plainte trouvée", $categoriePlainte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createCategoriePlainte(StoreCategoriePlainteRequest $request)
    {
        try {
            $categoriePlainte = $this->categoriePlainteService->createCategoriePlainte($request->validated());
            return $this->sendSuccessResponse("Catégorie de plainte créée", $categoriePlainte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategoriePlainte(UpdateCategoriePlainteRequest $request, $id)
    {
        try {
            $categoriePlainte = $this->categoriePlainteService->updateCategoriePlainte($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie de plainte modifiée", $categoriePlainte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategoriePlainte($id)
    {
        try {
            $this->categoriePlainteService->deleteCategoriePlainte($id);
            return $this->sendSuccessResponse("Catégorie de plainte supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
