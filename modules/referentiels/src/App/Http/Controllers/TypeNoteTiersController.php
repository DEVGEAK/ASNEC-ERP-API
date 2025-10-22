<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\TypeNoteTiersService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TypeNoteTiersController extends ApiResponse
{
    use AuthUserTrait;

    protected $typeNoteTiersService;

    public function __construct(TypeNoteTiersService $typeNoteTiersService)
    {
        $this->typeNoteTiersService = $typeNoteTiersService;
    }

    public function getAllTypeNoteTiers(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("TypeNoteTiersController::getAllTypeNoteTiers - Début");
            $typeNoteTiers = $this->typeNoteTiersService->getAllTypeNoteTiers();
            Log::info("TypeNoteTiersController::getAllTypeNoteTiers - Succès", ['count' => $typeNoteTiers->count()]);
            return $this->sendSuccessResponse("Liste des types de note tiers", $typeNoteTiers);
        } catch (Exception $e) {
            Log::error("TypeNoteTiersController::getAllTypeNoteTiers - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getTypeNoteTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeNoteTiers = $this->typeNoteTiersService->getTypeNoteTiers($id);
            return $this->sendSuccessResponse("Type de note tiers trouvé", $typeNoteTiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTypeNoteTiers(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:type_note_tiers,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $typeNoteTiers = $this->typeNoteTiersService->createTypeNoteTiers($request->all());

            return $this->sendSuccessResponse("Type de note tiers créé avec succès", $typeNoteTiers, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateTypeNoteTiers($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:type_note_tiers,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $typeNoteTiers = $this->typeNoteTiersService->updateTypeNoteTiers($request->all(), $id);

            return $this->sendSuccessResponse(
                "Type de note tiers mis à jour avec succès",
                $typeNoteTiers,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTypeNoteTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->typeNoteTiersService->deleteTypeNoteTiers($id);
            return $this->sendSuccessResponse("Type de note tiers supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

