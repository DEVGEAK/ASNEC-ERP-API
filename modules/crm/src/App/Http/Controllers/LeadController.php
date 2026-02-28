<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Http\Request\ChangeLeadStatusRequest;
use Asnec\Crm\App\Http\Request\GetLeadsFilteredRequest;
use Asnec\Crm\App\Http\Request\ManageLeadAgentsRequest;
use Asnec\Crm\App\Http\Request\StoreLeadRequest;
use Asnec\Crm\App\Http\Request\UpdateLeadRequest;
use Asnec\Crm\App\Interfaces\ILeadRuleService;
use Asnec\Crm\App\Interfaces\ILeadStatusService;
use Asnec\Crm\App\Interfaces\LeadInterface;
use Asnec\Crm\App\Services\HistoriqueLeadService;
use Exception;
use Illuminate\Support\Facades\Log;

class LeadController extends ApiResponse
{
    protected $leadService;
    protected $leadRuleService;
    protected $historiqueService;
    protected $leadStatusService;

    public function __construct(
        LeadInterface $leadService,
        ILeadRuleService $leadRuleService,
        HistoriqueLeadService $historiqueService,
        ILeadStatusService $leadStatusService
    ) {
        $this->leadService = $leadService;
        $this->leadRuleService = $leadRuleService;
        $this->historiqueService = $historiqueService;
        $this->leadStatusService = $leadStatusService;
    }

    public function getAllLeads(): \Illuminate\Http\JsonResponse
    {
        try {
            $leads = $this->leadService->getAllLeads();
            return $this->sendSuccessResponse('Liste des leads', $leads);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getLeadsFiltered(GetLeadsFilteredRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validated();
            $perPage = $validated['per_page'] ?? 20;
            unset($validated['per_page']);
            $filters = $validated;
            $leads = $this->leadService->getLeadsWithFilters($filters, $perPage);

            return $this->sendSuccessResponse('Liste des leads filtres', $leads);
        } catch (Exception $e) {
            Log::error('LeadController::getLeadsFiltered - Erreur', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->getLead($id);
            $leadArray = $lead->toArray();
            $leadArray['sourceLead'] = $lead->sourceLead ? $lead->sourceLead->toArray() : null;
            $leadArray['secteurActivite'] = $lead->secteurActivite ? $lead->secteurActivite->toArray() : null;
            $leadArray['equipe'] = $lead->equipe ? $lead->equipe->toArray() : null;
            $leadArray['ville'] = $lead->ville ? $lead->ville->toArray() : null;

            return $this->sendSuccessResponse('Lead trouve', $leadArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createLead(StoreLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadService->createLead($request->validated());
            return $this->sendSuccessResponse('Lead cree avec succes', $lead, 201);
        } catch (Exception $e) {
            Log::error('LeadController::createLead - Erreur', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateLead($id, UpdateLeadRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadRuleService->getLeadOrFailIfLost($id, 'Impossible de modifier un lead perdu');

            $lead = $this->leadService->updateLead($request->validated(), $id);
            $leadArray = $lead->toArray();
            $leadArray['sourceLead'] = $lead->sourceLead ? $lead->sourceLead->toArray() : null;
            $leadArray['secteurActivite'] = $lead->secteurActivite ? $lead->secteurActivite->toArray() : null;
            $leadArray['equipe'] = $lead->equipe ? $lead->equipe->toArray() : null;
            $leadArray['ville'] = $lead->ville ? $lead->ville->toArray() : null;

            return $this->sendSuccessResponse('Lead mis a jour avec succes', $leadArray, 200);
        } catch (Exception $e) {
            Log::error('LeadController::updateLead - Erreur', [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteLead($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadService->deleteLead($id);
            return $this->sendSuccessResponse('Lead supprime avec succes', null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function assignAgents($id, ManageLeadAgentsRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadRuleService->getLeadOrFailIfLost($id, "Impossible d'assigner des agents a un lead perdu");
            $lead = $this->leadService->assignAgents($id, $request->validated()['agent_ids']);
            return $this->sendSuccessResponse('Agents assignes avec succes', $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function syncAgents($id, ManageLeadAgentsRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadRuleService->getLeadOrFailIfLost($id, "Impossible de modifier les agents d'un lead perdu");
            $lead = $this->leadService->syncAgents($id, $request->validated()['agent_ids']);
            return $this->sendSuccessResponse('Agents synchronises avec succes', $lead, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function removeAgent($leadId, $agentId): \Illuminate\Http\JsonResponse
    {
        try {
            $this->leadRuleService->getLeadOrFailIfLost($leadId, "Impossible de retirer un agent d'un lead perdu");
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
            return $this->sendSuccessResponse('Agents du lead', $agents);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getHistorique($id): \Illuminate\Http\JsonResponse
    {
        try {
            $historique = $this->historiqueService->getHistoriqueByLead($id);
            return $this->sendSuccessResponse('Historique du lead', $historique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function changeEtat($id, ChangeLeadStatusRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $lead = $this->leadStatusService->changeStatus($id, $request->validated());
            return $this->sendSuccessResponse('Etat du lead modifie avec succes', $lead);
        } catch (Exception $e) {
            Log::error('LeadController::changeEtat - Erreur', [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }
}
