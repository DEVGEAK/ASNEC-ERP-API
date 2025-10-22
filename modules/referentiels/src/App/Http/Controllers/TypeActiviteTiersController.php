<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\TypeActiviteTiersService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TypeActiviteTiersController extends ApiResponse
{
    use AuthUserTrait;

    protected $typeActiviteTiersService;

    public function __construct(TypeActiviteTiersService $typeActiviteTiersService)
    {
        $this->typeActiviteTiersService = $typeActiviteTiersService;
    }

    public function getAllTypeActiviteTiers(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("TypeActiviteTiersController::getAllTypeActiviteTiers - Début");
            $typeActiviteTiers = $this->typeActiviteTiersService->getAllTypeActiviteTiers();
            Log::info("TypeActiviteTiersController::getAllTypeActiviteTiers - Succès", ['count' => $typeActiviteTiers->count()]);
            return $this->sendSuccessResponse("Liste des types d'activités tiers", $typeActiviteTiers);
        } catch (Exception $e) {
            Log::error("TypeActiviteTiersController::getAllTypeActiviteTiers - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getTypeActiviteTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeActiviteTiers = $this->typeActiviteTiersService->getTypeActiviteTiers($id);
            return $this->sendSuccessResponse("Type d'activité tiers trouvé", $typeActiviteTiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTypeActiviteTiers(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:type_activites_tiers,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $typeActiviteTiers = $this->typeActiviteTiersService->createTypeActiviteTiers($request->all());

            return $this->sendSuccessResponse("Type d'activité tiers créé avec succès", $typeActiviteTiers, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateTypeActiviteTiers($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:type_activites_tiers,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $typeActiviteTiers = $this->typeActiviteTiersService->updateTypeActiviteTiers($request->all(), $id);

            return $this->sendSuccessResponse(
                "Type d'activité tiers mis à jour avec succès",
                $typeActiviteTiers,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTypeActiviteTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->typeActiviteTiersService->deleteTypeActiviteTiers($id);
            return $this->sendSuccessResponse("Type d'activité tiers supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

