<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\ICategoriePlanComptableService;
use Asnec\Comptabilite\App\Models\CategoriePlanComptable;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CategoriePlanComptableController extends ApiResponse
{
    use AuthUserTrait;

    protected ICategoriePlanComptableService $categoriePlanComptableService;

    public function __construct(ICategoriePlanComptableService $categoriePlanComptableService)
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
            Log::error("CategoriePlanComptableController::index - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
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

    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $categorie = $this->categoriePlanComptableService->createCategoriePlanComptable($request->all());
            return $this->sendSuccessResponse("Catégorie de plan comptable créée", $categorie, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $categorie = $this->categoriePlanComptableService->updateCategoriePlanComptable($request->all(), $id);
            return $this->sendSuccessResponse("Catégorie de plan comptable modifiée", $categorie, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = CategoriePlanComptable::findOrFail($id);

            $categorie->deleted_by = $this->getAuthenticatedUserId();
            $categorie->save();
            $categorie->delete();

            return $this->sendSuccessResponse("Catégorie de plan comptable supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

