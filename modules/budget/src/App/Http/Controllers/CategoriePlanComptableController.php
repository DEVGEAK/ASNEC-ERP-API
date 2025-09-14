<?php

namespace Asnec\Budget\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budget\App\Http\Request\StoreCategoriePlanComptableRequest;
use Asnec\Budget\App\Http\Request\UpdateCategoriePlanComptableRequest;
use Asnec\Budget\App\Models\CategoriePlanComptable;
use Asnec\Budget\App\Services\CategoriePlanComptableService;
use Exception;
use Illuminate\Http\Request;

class CategoriePlanComptableController extends ApiResponse
{
    protected CategoriePlanComptableService $categoriePlanComptableService;

    public function __construct(CategoriePlanComptableService $categoriePlanComptableService)
    {
        $this->categoriePlanComptableService = $categoriePlanComptableService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'search']);
            $categories = $this->categoriePlanComptableService->filterCategoriePlanComptable($filters);
            return $this->sendSuccessResponse("Liste des catégories de plan comptable", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categoriePlanComptableService->getAllCategoriePlanComptable($id);
            return $this->sendSuccessResponse("Catégorie de plan comptable trouvée", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreCategoriePlanComptableRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categoriePlanComptableService->createCategoriePlanComptable($request->validated());
            return $this->sendSuccessResponse("Catégorie de plan comptable créée", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateCategoriePlanComptableRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categoriePlanComptableService->updateCategoriePlanComptable($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie de plan comptable modifiée", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = CategoriePlanComptable::findOrFail($id);

            $categorie->deleted_by = auth()->user()->id;
            $categorie->save();
            $categorie->delete();

            return $this->sendSuccessResponse("Catégorie de plan comptable supprimée", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}