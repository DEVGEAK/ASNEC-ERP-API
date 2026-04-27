<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Projet\App\Models\Tache;
use Asnec\Projet\App\Services\ProjetEquipeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TacheEquipeController extends ApiResponse
{
    public function __construct(protected ProjetEquipeService $service) {}

    /**
     * Liste les équipes (avec leurs agents) assignées à une tâche.
     */
    public function index(int $tacheId): JsonResponse
    {
        try {
            $tache   = Tache::findOrFail($tacheId);
            $equipes = $this->service->getEquipesTache($tacheId, $tache->projet_id);
            return $this->sendSuccessResponse('Équipes de la tâche récupérées.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Assigne une équipe (avec agents optionnels) à une tâche.
     * Body: { equipe_id, agents: [{ agent_id, role_projet?, qualification?, description?, statut? }] }
     */
    public function store(Request $request, int $tacheId): JsonResponse
    {
        try {
            $tache = Tache::findOrFail($tacheId);

            $request->validate([
                'equipe_id'                  => 'required|integer|exists:crm_equipes,id',
                'agents'                     => 'nullable|array',
                'agents.*.agent_id'          => 'required|integer|exists:agents,id',
                'agents.*.role_projet'       => 'nullable|string|max:255',
                'agents.*.qualification'     => 'nullable|string|max:255',
                'agents.*.description'       => 'nullable|string',
                'agents.*.statut'            => 'nullable|in:actif,inactif,en_attente',
            ]);

            $equipes = $this->service->assignerEquipeTache(
                $tacheId,
                $tache->projet_id,
                $request->integer('equipe_id'),
                $request->input('agents', [])
            );

            return $this->sendSuccessResponse('Équipe assignée à la tâche.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Retire une équipe et tous ses agents d'une tâche.
     */
    public function destroy(int $tacheId, int $equipeId): JsonResponse
    {
        try {
            $equipes = $this->service->retirerEquipeTache($tacheId, $equipeId);
            return $this->sendSuccessResponse('Équipe retirée de la tâche.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Met à jour les informations d'un agent sur une tâche.
     */
    public function updateAgent(Request $request, int $tacheId, int $equipeId, int $agentId): JsonResponse
    {
        try {
            $request->validate([
                'role_projet'   => 'nullable|string|max:255',
                'qualification' => 'nullable|string|max:255',
                'description'   => 'nullable|string',
                'statut'        => 'nullable|in:actif,inactif,en_attente',
            ]);

            $equipes = $this->service->updateAgentTache($tacheId, $equipeId, $agentId, $request->only([
                'role_projet', 'qualification', 'description', 'statut',
            ]));

            return $this->sendSuccessResponse('Membre mis à jour.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Retire un agent individuel d'une tâche.
     */
    public function destroyAgent(int $tacheId, int $equipeId, int $agentId): JsonResponse
    {
        try {
            $equipes = $this->service->retirerAgentTache($tacheId, $equipeId, $agentId);
            return $this->sendSuccessResponse('Membre retiré de la tâche.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
