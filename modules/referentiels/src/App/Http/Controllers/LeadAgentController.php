<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Services\LeadAgentService;
use Exception;
use Illuminate\Support\Facades\Log;

class LeadAgentController extends ApiResponse
{
    protected $leadAgentService;

    public function __construct(LeadAgentService $leadAgentService)
    {
        $this->leadAgentService = $leadAgentService;
    }

    public function getAllLeadAgents(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("LeadAgentController::getAllLeadAgents - Début");
            $leadAgents = $this->leadAgentService->getAllLeadAgents();
            Log::info("LeadAgentController::getAllLeadAgents - Succès", ['count' => $leadAgents->count()]);
            return $this->sendSuccessResponse("Liste des agents de leads", $leadAgents);
        } catch (Exception $e) {
            Log::error("LeadAgentController::getAllLeadAgents - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }
}

