<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Http\Request\StoreLeadRequest;
use Asnec\Crm\App\Http\Request\UpdateLeadRequest;
use Asnec\Crm\App\Services\LeadService;
use Asnec\Crm\App\Services\HistoriqueLeadService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LeadController extends ApiResponse
{
    use AuthUserTrait;

    protected $leadService;
    protected $historiqueService;

    public function __construct(LeadService $leadService, HistoriqueLeadService $historiqueService)
    {
        $this->leadService = $leadService;
        $this->historiqueService = $historiqueService;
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
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($id);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible de modifier un lead perdu")
                );
            }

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
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($id);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible d'assigner des agents à un lead perdu")
                );
            }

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
     * Synchroniser les agents d'un lead (remplace tous les agents existants)
     */
    public function syncAgents($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($id);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible de modifier les agents d'un lead perdu")
                );
            }

            $request->validate([
                'agent_ids' => 'required|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            $lead = $this->leadService->syncAgents($id, $request->agent_ids);
            return $this->sendSuccessResponse("Agents synchronisés avec succès", $lead, 200);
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
            // Vérifier si le lead est perdu
            $lead = $this->leadService->getLead($leadId);
            if ($lead->etat_lead === 'PERDU') {
                return $this->sendErrorResponse(
                    new Exception("Impossible de retirer un agent d'un lead perdu")
                );
            }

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

    /**
     * Récupérer l'historique d'un lead
     */
    public function getHistorique($id): \Illuminate\Http\JsonResponse
    {
        try {
            $historique = $this->historiqueService->getHistoriqueByLead($id);
            return $this->sendSuccessResponse("Historique du lead", $historique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Changer l'état d'un lead avec raison
     */
    public function changeEtat($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'etat_lead' => 'required|in:NOUVEAU,QUALIFIE,PROPOSITION,GAGNE,PERDU,STANDBY',
                'raison' => 'nullable|string',
            ]);

            $lead = $this->leadService->getLead($id);
            $ancienEtat = $lead->etat_lead;

            // Mettre à jour l'état
            $lead = $this->leadService->updateLead([
                'etat_lead' => $request->etat_lead
            ], $id);

            // Créer l'historique avec la nouvelle structure
            $description = "État changé de {$ancienEtat} à {$request->etat_lead}";
            if ($request->raison) {
                $description .= " - Raison: {$request->raison}";
            }

            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $id,
                'status_changed',
                $description,
                [
                    'old_status' => $ancienEtat,
                    'new_status' => $request->etat_lead,
                    'reason' => $request->raison
                ]
            );

            return $this->sendSuccessResponse("État du lead modifié avec succès", $lead);
        } catch (Exception $e) {
            Log::error("LeadController::changeEtat - Erreur", [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }
}

