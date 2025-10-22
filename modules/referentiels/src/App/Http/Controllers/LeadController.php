<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\LeadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LeadController extends ApiResponse
{
    use AuthUserTrait;

    protected $leadService;

    public function __construct(LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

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

    public function getLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->getLead($id);
            return $this->sendSuccessResponse("Lead trouvé", $lead);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createLead(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'entreprise' => 'nullable|string|max:255',
                'email' => 'required|email|unique:leads,email',
                'telephone' => 'nullable|string|max:20',
                'fonction' => 'nullable|string|max:255',
                'source_leads_id' => 'nullable|exists:source_leads,id',
                'secteur_activite_id' => 'nullable|exists:secteur_activites_tiers,id',
                'taille' => 'nullable|string|max:50',
                'interet' => 'nullable|string|max:50',
                'etat_lead' => 'nullable|in:Nouveau,Contacté,Qualifié,Non intéressé',
                'score' => 'nullable|integer|min:0|max:100',
                'note_interne' => 'nullable|string',
                'date_derniere_interaction' => 'nullable|date',
                'agent_ids' => 'nullable|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $lead = $this->leadService->createLead($request->all());

            return $this->sendSuccessResponse("Lead créé avec succès", $lead, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateLead($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'entreprise' => 'nullable|string|max:255',
                'email' => 'required|email|unique:leads,email,' . $id,
                'telephone' => 'nullable|string|max:20',
                'fonction' => 'nullable|string|max:255',
                'source_leads_id' => 'nullable|exists:source_leads,id',
                'secteur_activite_id' => 'nullable|exists:secteur_activites_tiers,id',
                'taille' => 'nullable|string|max:50',
                'interet' => 'nullable|string|max:50',
                'etat_lead' => 'nullable|in:Nouveau,Contacté,Qualifié,Non intéressé',
                'score' => 'nullable|integer|min:0|max:100',
                'note_interne' => 'nullable|string',
                'date_derniere_interaction' => 'nullable|date',
                'agent_ids' => 'nullable|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $lead = $this->leadService->updateLead($request->all(), $id);

            return $this->sendSuccessResponse("Lead mis à jour avec succès", $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadService->deleteLead($id);
            return $this->sendSuccessResponse("Lead supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function assignAgents($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'agent_ids' => 'required|array',
                'agent_ids.*' => 'exists:users,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $lead = $this->leadService->assignAgents($id, $request->agent_ids);

            return $this->sendSuccessResponse("Agents assignés avec succès", $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function removeAgent($leadId, $agentId): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->leadService->removeAgent($leadId, $agentId);
            return $this->sendSuccessResponse($result['message'], null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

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

