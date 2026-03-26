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
                'equipe_id'              => 'required|integer|exists:equipes,id',
                'agents'                 => 'nullable|array',
                'agents.*.agent_id'      => 'required|integer|exists:agents,id',
                'agents.*.role_projet'   => 'nullable|string|max:255',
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
     * Synchronise toutes les équipes du projet en une seule requête.
     * Body: { equipes: [{ equipe_id, agents: [{ agent_id, role_projet? }] }] }
     */
    public function sync(Request $request, int $projetId): JsonResponse
    {
        try {
            $request->validate([
                'equipes'                        => 'required|array',
                'equipes.*.equipe_id'            => 'required|integer|exists:equipes,id',
                'equipes.*.agents'               => 'nullable|array',
                'equipes.*.agents.*.agent_id'    => 'required|integer|exists:agents,id',
                'equipes.*.agents.*.role_projet' => 'nullable|string|max:255',
            ]);

            $equipes = $this->service->syncEquipes($projetId, $request->input('equipes', []));
            return $this->sendSuccessResponse('Équipes synchronisées.', $equipes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
