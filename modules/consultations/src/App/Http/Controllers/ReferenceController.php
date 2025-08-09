<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Consultations\App\Services\ReferenceService;
use Exception;

class ReferenceController extends ApiResponse
{
    protected ReferenceService $referenceService;

    public function __construct(ReferenceService $referenceService)
    {
        $this->referenceService = $referenceService;
    }

    public function getAllReferences()
    {
        try {
            $references = $this->referenceService->getAllReferences();
            return $this->sendSuccessResponse("Liste de toutes les références", $references);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getReferencesByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $references = $this->referenceService->getReferencesByType($type);
            return $this->sendSuccessResponse("Liste des références du jour de type: {$type}", $references);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getReferenceById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $reference = $this->referenceService->getReferenceById($id);
            return $this->sendSuccessResponse("Référence trouvée", $reference);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createReference(\Illuminate\Http\Request $request)
    {
        try {
            $reference = $this->referenceService->createReference($request->all());
            return $this->sendSuccessResponse("Référence créée", $reference);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateReference(\Illuminate\Http\Request $request, $id)
    {
        try {
            $reference = $this->referenceService->updateReference($request->all(), $id);
            return $this->sendSuccessResponse("Référence modifiée", $reference);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteReference($id)
    {
        try {
            $this->referenceService->deleteReference($id);
            return $this->sendSuccessResponse("Référence supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
} 