<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Http\Requests\StoreLeadRequest;
use Asnec\Referentiels\App\Http\Requests\UpdateLeadRequest;
use Asnec\Referentiels\App\Services\LeadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LeadController extends ApiResponse
{
    use AuthUserTrait;

    protected $leadService;

    public function __construct(LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

    /**
     * Récupérer tous les leads
     */
    public function getAllLeads(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("LeadController::getAllLeads - Début");
            $leads = $this->leadService->getAllLeads();
            Log::info("LeadController::getAllLeads - Succès", ['count' => $leads->count()]);
            return $this->sendSuccessResponse("Liste des leads", $leads);
        } catch (Exception $e) {
            Log::error("LeadController::getAllLeads - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer un lead spécifique
     */
    public function getLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->getLead($id);
            return $this->sendSuccessResponse("Lead trouvé", $lead);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer un nouveau lead
     */
    public function createLead(StoreLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->createLead($request->validated());
            return $this->sendSuccessResponse("Lead créé avec succès", $lead, 201);
        } catch (Exception $e) {
            Log::error("LeadController::createLead - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un lead
     */
    public function updateLead($id, UpdateLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->updateLead($request->validated(), $id);
            return $this->sendSuccessResponse("Lead mis à jour avec succès", $lead, 200);
        } catch (Exception $e) {
            Log::error("LeadController::updateLead - Erreur", [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer un lead
     */
    public function deleteLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadService->deleteLead($id);
            return $this->sendSuccessResponse("Lead supprimé avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Assigner des agents à un lead
     */
    public function assignAgents($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'agent_ids' => 'required|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            $lead = $this->leadService->assignAgents($id, $request->agent_ids);
            return $this->sendSuccessResponse("Agents assignés avec succès", $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Retirer un agent d'un lead
     */
    public function removeAgent($leadId, $agentId): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->leadService->removeAgent($leadId, $agentId);
            return $this->sendSuccessResponse($result['message'], null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les agents d'un lead
     */
    public function getLeadAgents($id): \Illuminate\Http\JsonResponse
    {
        try {
            $agents = $this->leadService->getLeadAgents($id);
            return $this->sendSuccessResponse("Agents du lead", $agents);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
