<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Projet\App\Http\Request\Tache\StoreTacheRequest;
use Asnec\Projet\App\Http\Request\Tache\UpdateTacheRequest;
use Asnec\Projet\App\Http\Request\Tache\UpdateStatutTacheRequest;
use Asnec\Projet\App\Http\Request\Tache\AssignerTacheRequest;
use Asnec\Projet\App\Http\Request\Tache\StoreDependanceRequest;
use Asnec\Projet\App\Http\Resources\TacheResource;
use Asnec\Projet\App\Http\Resources\TacheDetailResource;
use Asnec\Projet\App\Interfaces\ITacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TacheController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(protected ITacheService $tacheService) {}

    public function index(Request $request, int $projetId): JsonResponse
    {
        try {
            $filtres = $request->only(['statut', 'priorite', 'phase_id', 'assignee_id', 'parent_tache_id']);
            $taches = $this->tacheService->lister($projetId, $filtres);

            return $this->sendSuccessResponse(
                'Liste des tâches récupérée.',
                TacheResource::collection($taches),
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $tache = $this->tacheService->getDetail($id);

            if (!$tache) {
                return $this->sendErrorResponse('Tâche introuvable.', [], 404);
            }

            return $this->sendSuccessResponse('Détails de la tâche.', new TacheDetailResource($tache), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreTacheRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['created_by'] = $this->getAuthenticatedUserId();
            $tache = $this->tacheService->creer($data);

            return $this->sendSuccessResponse('Tâche créée avec succès.', new TacheDetailResource($tache), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateTacheRequest $request, int $id): JsonResponse
    {
        try {
            $tache = $this->tacheService->modifier($id, $request->validated());

            return $this->sendSuccessResponse('Tâche mise à jour.', new TacheResource($tache), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->tacheService->supprimer($id);

            return $this->sendSuccessResponse('Tâche supprimée.', ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function changerStatut(UpdateStatutTacheRequest $request, int $id): JsonResponse
    {
        try {
            $tache = $this->tacheService->changerStatut($id, $request->input('statut'));

            return $this->sendSuccessResponse('Statut de la tâche mis à jour.', new TacheResource($tache), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function deplacerVersPhase(Request $request, int $id): JsonResponse
    {
        try {
            $phaseId = $request->input('phase_id'); // nullable
            $tache = $this->tacheService->deplacerVersPhase($id, $phaseId ? (int) $phaseId : null);

            return $this->sendSuccessResponse('Tâche déplacée.', new TacheResource($tache), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function assigner(AssignerTacheRequest $request, int $id): JsonResponse
    {
        try {
            $assignation = $this->tacheService->assigner(
                $id,
                $request->input('user_id'),
                $this->getAuthenticatedUserId()
            );

            return $this->sendSuccessResponse('Tâche assignée.', $assignation, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function desassigner(int $id, int $userId): JsonResponse
    {
        try {
            $this->tacheService->desassigner($id, $userId);

            return $this->sendSuccessResponse('Assignation supprimée.', [], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function ajouterDependance(StoreDependanceRequest $request, int $id): JsonResponse
    {
        try {
            $dependance = $this->tacheService->ajouterDependance(
                $id,
                $request->input('tache_predecesseur_id'),
                $request->input('type', 'finish_to_start'),
                $request->input('decalage_jours', 0)
            );

            return $this->sendSuccessResponse('Dépendance ajoutée.', $dependance, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function supprimerDependance(int $dependanceId): JsonResponse
    {
        try {
            $this->tacheService->supprimerDependance($dependanceId);

            return $this->sendSuccessResponse('Dépendance supprimée.', ['id' => $dependanceId], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
