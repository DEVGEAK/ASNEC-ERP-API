<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\SourceLeadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SourceLeadController extends ApiResponse
{
    use AuthUserTrait;

    protected $sourceLeadService;

    public function __construct(SourceLeadService $sourceLeadService)
    {
        $this->sourceLeadService = $sourceLeadService;
    }

    public function getAllSourceLeads(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("SourceLeadController::getAllSourceLeads - Début");
            $sourceLeads = $this->sourceLeadService->getAllSourceLeads();
            Log::info("SourceLeadController::getAllSourceLeads - Succès", ['count' => $sourceLeads->count()]);
            return $this->sendSuccessResponse("Liste des sources de leads", $sourceLeads);
        } catch (Exception $e) {
            Log::error("SourceLeadController::getAllSourceLeads - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getSourceLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $sourceLead = $this->sourceLeadService->getSourceLead($id);
            return $this->sendSuccessResponse("Source de lead trouvée", $sourceLead);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createSourceLead(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:source_leads,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $sourceLead = $this->sourceLeadService->createSourceLead($request->all());

            return $this->sendSuccessResponse("Source de lead créée avec succès", $sourceLead, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateSourceLead($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:source_leads,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $sourceLead = $this->sourceLeadService->updateSourceLead($request->all(), $id);

            return $this->sendSuccessResponse(
                "Source de lead mise à jour avec succès",
                $sourceLead,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteSourceLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->sourceLeadService->deleteSourceLead($id);
            return $this->sendSuccessResponse("Source de lead supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

