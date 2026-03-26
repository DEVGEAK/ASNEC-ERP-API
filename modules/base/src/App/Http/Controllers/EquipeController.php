<?php

namespace Asnec\Base\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Base\App\Http\Request\StoreEquipeRequest;
use Asnec\Base\App\Http\Request\UpdateEquipeRequest;
use Asnec\Base\App\Services\EquipeService;
use Exception;
use Illuminate\Http\Request;

class EquipeController extends ApiResponse
{
    protected EquipeService $equipeService;

    public function __construct(EquipeService $equipeService)
    {
        $this->equipeService = $equipeService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['type', 'actif']);
            $equipes = $this->equipeService->getAllEquipes($filters);
            return $this->sendSuccessResponse("Équipes récupérées", $equipes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $equipe = $this->equipeService->getEquipe($id);
            return $this->sendSuccessResponse("Équipe trouvée", $equipe);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function store(StoreEquipeRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $equipe = $this->equipeService->createEquipe($request->validated());
            return $this->sendSuccessResponse("Équipe créée avec succès", $equipe);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function update(UpdateEquipeRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $equipe = $this->equipeService->updateEquipe($request->validated(), $id);
            return $this->sendSuccessResponse("Équipe mise à jour avec succès", $equipe);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->equipeService->deleteEquipe($id);
            return $this->sendSuccessResponse("Équipe supprimée avec succès", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function assignAgents(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'agent_ids'                  => 'required|array',
                'agent_ids.*.agent_id'       => 'required|exists:agents,id',
                'agent_ids.*.role_equipe'    => 'nullable|string',
            ]);
            $equipe = $this->equipeService->assignAgents($id, $request->agent_ids);
            return $this->sendSuccessResponse("Agents assignés avec succès", $equipe);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function removeAgent($equipeId, $agentId): \Illuminate\Http\JsonResponse
    {
        try {
            $equipe = $this->equipeService->removeAgent($equipeId, $agentId);
            return $this->sendSuccessResponse("Agent retiré avec succès", $equipe);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function getAgents($id): \Illuminate\Http\JsonResponse
    {
        try {
            $agents = $this->equipeService->getEquipeAgents($id);
            return $this->sendSuccessResponse("Agents de l'équipe récupérés", $agents);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $equipe = $this->equipeService->toggleStatus($id);
            $status = $equipe->actif ? 'activée' : 'désactivée';
            return $this->sendSuccessResponse("Équipe {$status} avec succès", $equipe);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}
