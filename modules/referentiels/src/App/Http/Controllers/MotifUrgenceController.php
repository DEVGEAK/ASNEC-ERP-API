<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\MotifUrgenceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MotifUrgenceController extends ApiResponse
{
    use AuthUserTrait;

    protected $motifUrgenceService;

    public function __construct(MotifUrgenceService $motifUrgenceService)
    {
        $this->motifUrgenceService = $motifUrgenceService;
    }

    public function getAllMotifUrgences(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("MotifUrgenceController::getAllMotifUrgences - Début");
            $motifUrgences = $this->motifUrgenceService->getAllMotifUrgences();
            Log::info("MotifUrgenceController::getAllMotifUrgences - Succès", ['count' => $motifUrgences->count()]);
            return $this->sendSuccessResponse("Liste des motifs d'urgence", $motifUrgences);
        } catch (Exception $e) {
            Log::error("MotifUrgenceController::getAllMotifUrgences - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getMotifUrgence($id): \Illuminate\Http\JsonResponse
    {
        try {
            $motifUrgence = $this->motifUrgenceService->getMotifUrgence($id);
            return $this->sendSuccessResponse("Motif d'urgence trouvé", $motifUrgence);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createMotifUrgence(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:motif_urgences,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $motifUrgence = $this->motifUrgenceService->createMotifUrgence($request->all());

            return $this->sendSuccessResponse("Motif d'urgence créé avec succès", $motifUrgence, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateMotifUrgence($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:motif_urgences,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $motifUrgence = $this->motifUrgenceService->updateMotifUrgence($request->all(), $id);

            return $this->sendSuccessResponse(
                "Motif d'urgence mis à jour avec succès",
                $motifUrgence,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteMotifUrgence($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->motifUrgenceService->deleteMotifUrgence($id);
            return $this->sendSuccessResponse("Motif d'urgence supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}