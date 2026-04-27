<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Projet\App\Services\ProjetEquipeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjetEquipeController extends ApiResponse
{
    public function __construct(protected ProjetEquipeService $service) {}

    /**
     * Liste les équipes (avec leurs agents) assignées à un projet.
     */
    public function index(int $projetId): JsonResponse
    {
        try {
            $equipes = $this->service->getEquipes($projetId);
            return $this->sendSuccessResponse('Équipes du projet récupérées.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Assigne une équipe (avec agents optionnels) à un projet.
     * Body: { equipe_id, agents: [{ agent_id, role_projet? }] }
     */
    public function store(Request $request, int $projetId): JsonResponse
    {
        try {
            $request->validate([
                'equipe_id'                  => 'required|integer|exists:crm_equipes,id',
                'agents'                     => 'nullable|array',
                'agents.*.agent_id'          => 'required|integer|exists:agents,id',
                'agents.*.role_projet'       => 'nullable|string|max:255',
                'agents.*.qualification'     => 'nullable|string|max:255',
                'agents.*.description'       => 'nullable|string',
                'agents.*.statut'            => 'nullable|in:actif,inactif,en_attente',
            ]);

            $equipes = $this->service->assignerEquipe(
                $projetId,
                $request->integer('equipe_id'),
                $request->input('agents', [])
            );

            return $this->sendSuccessResponse('Équipe assignée au projet.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Retire une équipe et tous ses agents d'un projet.
     */
    public function destroy(int $projetId, int $equipeId): JsonResponse
    {
        try {
            $equipes = $this->service->retirerEquipe($projetId, $equipeId);
            return $this->sendSuccessResponse('Équipe retirée du projet.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Met à jour les informations d'un agent sur un projet.
     * Body: { role_projet?, qualification?, description?, statut? }
     */
    public function updateAgent(Request $request, int $projetId, int $equipeId, int $agentId): JsonResponse
    {
        try {
            $request->validate([
                'role_projet'   => 'nullable|string|max:255',
                'qualification' => 'nullable|string|max:255',
                'description'   => 'nullable|string',
                'statut'        => 'nullable|in:actif,inactif,en_attente',
            ]);

            $equipes = $this->service->updateAgent($projetId, $equipeId, $agentId, $request->only([
                'role_projet', 'qualification', 'description', 'statut',
            ]));

            return $this->sendSuccessResponse('Membre mis à jour.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Retire un agent individuel d'une équipe sur un projet.
     */
    public function destroyAgent(int $projetId, int $equipeId, int $agentId): JsonResponse
    {
        try {
            $equipes = $this->service->retirerAgent($projetId, $equipeId, $agentId);
            return $this->sendSuccessResponse('Membre retiré.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Synchronise toutes les équipes du projet en une seule requête.
     * Body: { equipes: [{ equipe_id, agents: [{ agent_id, role_projet? }] }] }
     */
    public function sync(Request $request, int $projetId): JsonResponse
    {
        try {
            $request->validate([
                'equipes'                                => 'required|array',
                'equipes.*.equipe_id'                    => 'required|integer|exists:crm_equipes,id',
                'equipes.*.agents'                       => 'nullable|array',
                'equipes.*.agents.*.agent_id'            => 'required|integer|exists:agents,id',
                'equipes.*.agents.*.role_projet'         => 'nullable|string|max:255',
                'equipes.*.agents.*.qualification'       => 'nullable|string|max:255',
                'equipes.*.agents.*.description'         => 'nullable|string',
                'equipes.*.agents.*.statut'              => 'nullable|in:actif,inactif,en_attente',
            ]);

            $equipes = $this->service->syncEquipes($projetId, $request->input('equipes', []));
            return $this->sendSuccessResponse('Équipes synchronisées.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
