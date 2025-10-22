<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\TypeRelanceTiersService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TypeRelanceTiersController extends ApiResponse
{
    use AuthUserTrait;

    protected $typeRelanceTiersService;

    public function __construct(TypeRelanceTiersService $typeRelanceTiersService)
    {
        $this->typeRelanceTiersService = $typeRelanceTiersService;
    }

    public function getAllTypeRelanceTiers(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("TypeRelanceTiersController::getAllTypeRelanceTiers - Début");
            $typeRelanceTiers = $this->typeRelanceTiersService->getAllTypeRelanceTiers();
            Log::info("TypeRelanceTiersController::getAllTypeRelanceTiers - Succès", ['count' => $typeRelanceTiers->count()]);
            return $this->sendSuccessResponse("Liste des types de relance tiers", $typeRelanceTiers);
        } catch (Exception $e) {
            Log::error("TypeRelanceTiersController::getAllTypeRelanceTiers - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getTypeRelanceTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeRelanceTiers = $this->typeRelanceTiersService->getTypeRelanceTiers($id);
            return $this->sendSuccessResponse("Type de relance tiers trouvé", $typeRelanceTiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTypeRelanceTiers(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:type_relance_tiers,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $typeRelanceTiers = $this->typeRelanceTiersService->createTypeRelanceTiers($request->all());

            return $this->sendSuccessResponse("Type de relance tiers créé avec succès", $typeRelanceTiers, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateTypeRelanceTiers($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:type_relance_tiers,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $typeRelanceTiers = $this->typeRelanceTiersService->updateTypeRelanceTiers($request->all(), $id);

            return $this->sendSuccessResponse(
                "Type de relance tiers mis à jour avec succès",
                $typeRelanceTiers,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTypeRelanceTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->typeRelanceTiersService->deleteTypeRelanceTiers($id);
            return $this->sendSuccessResponse("Type de relance tiers supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

