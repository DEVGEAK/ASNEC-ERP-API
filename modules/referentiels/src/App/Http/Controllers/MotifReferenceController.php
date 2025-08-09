<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\MotifReferenceService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MotifReferenceController extends ApiResponse
{
    use AuthUserTrait;

    protected $motifReferenceService;

    public function __construct(MotifReferenceService $motifReferenceService)
    {
        $this->motifReferenceService = $motifReferenceService;
    }

    public function getAllMotifReferences(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("MotifReferenceController::getAllMotifReferences - Début");
            $motifReferences = $this->motifReferenceService->getAllMotifReferences();
            Log::info("MotifReferenceController::getAllMotifReferences - Succès", ['count' => $motifReferences->count()]);
            return $this->sendSuccessResponse("Liste des motifs de référence", $motifReferences);
        } catch (Exception $e) {
            Log::error("MotifReferenceController::getAllMotifReferences - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getMotifReference($id): \Illuminate\Http\JsonResponse
    {
        try {
            $motifReference = $this->motifReferenceService->getMotifReference($id);
            return $this->sendSuccessResponse("Motif de référence trouvé", $motifReference);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createMotifReference(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:motif_references,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $motifReference = $this->motifReferenceService->createMotifReference($request->all());

            return $this->sendSuccessResponse("Motif de référence créé avec succès", $motifReference, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateMotifReference($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:motif_references,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $motifReference = $this->motifReferenceService->updateMotifReference($request->all(), $id);

            return $this->sendSuccessResponse(
                "Motif de référence mis à jour avec succès",
                $motifReference,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteMotifReference($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->motifReferenceService->deleteMotifReference($id);
            return $this->sendSuccessResponse("Motif de référence supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}