<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgentRequest;
use App\Http\Requests\UpdateAgentRequest;
use App\Interfaces\AgentInterface;
use Exception;
use Illuminate\Support\Facades\Log;

class AgentController extends ApiResponse
{
    protected $agentService;

    public function __construct(AgentInterface $agentService)
    {
        $this->agentService = $agentService;
    }

    public function getAllAgents(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info('AgentController::getAllAgents - Debut');
            $agents = $this->agentService->getAllAgents();
            Log::info('AgentController::getAllAgents - Succes', ['count' => $agents->count()]);
            return $this->sendSuccessResponse('Liste des agents', $agents);
        } catch (Exception $e) {
            Log::error('AgentController::getAllAgents - Erreur', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getAgent($id): \Illuminate\Http\JsonResponse
    {
        try {
            $agent = $this->agentService->getAgent($id);
            return $this->sendSuccessResponse('Agent trouve', $agent);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createAgent(StoreAgentRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $agent = $this->agentService->createAgent($request->validated());
            return $this->sendSuccessResponse('Agent cree avec succes', $agent, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateAgent($id, UpdateAgentRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $agent = $this->agentService->updateAgent($request->validated(), $id);
            return $this->sendSuccessResponse('Agent mis a jour avec succes', $agent, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteAgent($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->agentService->deleteAgent($id);
            return $this->sendSuccessResponse('Agent supprime', null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
