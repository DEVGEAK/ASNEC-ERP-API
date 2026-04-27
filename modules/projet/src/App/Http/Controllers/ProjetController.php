<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Projet\App\Http\Request\Projet\StoreProjetRequest;
use Asnec\Projet\App\Http\Request\Projet\UpdateProjetRequest;
use Asnec\Projet\App\Http\Resources\ProjetDetailResource;
use Asnec\Projet\App\Http\Resources\ProjetResource;
use Asnec\Projet\App\Interfaces\IProjetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjetController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(protected IProjetService $projetService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $entrepriseId = $request->query('entreprise_id');

            if (!$entrepriseId) {
                return $this->sendErrorResponse('Le paramètre entreprise_id est obligatoire.', [], 422);
            }

            $filtres = $request->only(['statut', 'priorite', 'type', 'chef_projet_id', 'visibilite', 'exclude_statuts', 'search']);
            $projets = $this->projetService->lister((int) $entrepriseId, $filtres);

            return $this->sendSuccessResponse(
                'Liste des projets récupérée.',
                ProjetResource::collection($projets),
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(string|int $id): JsonResponse
    {
        try {
            $projet = $this->projetService->getDetail((int) $id);

            if (!$projet) {
                return $this->sendErrorResponse('Projet introuvable.', [], 404);
            }

            return $this->sendSuccessResponse('Détails du projet.', new ProjetDetailResource($projet), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreProjetRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $data['created_by'] = $this->getAuthenticatedUserId();
            $projet = $this->projetService->creer($data);

            return $this->sendSuccessResponse('Projet créé avec succès.', new ProjetDetailResource($projet), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateProjetRequest $request, string|int $id): JsonResponse
    {
        try {
            $projet = $this->projetService->modifier((int) $id, $request->validated());

            return $this->sendSuccessResponse('Projet mis à jour.', new ProjetResource($projet), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(string|int $id): JsonResponse
    {
        try {
            $this->projetService->supprimer((int) $id);

            return $this->sendSuccessResponse('Projet supprimé.', ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function archiver(string|int $id): JsonResponse
    {
        try {
            $projet = $this->projetService->archiver((int) $id);

            return $this->sendSuccessResponse('Projet archivé.', new ProjetResource($projet), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function restaurer(string|int $id): JsonResponse
    {
        try {
            $projet = $this->projetService->restaurer((int) $id);

            return $this->sendSuccessResponse('Projet restauré.', new ProjetResource($projet), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function recalculerAvancement(string|int $id): JsonResponse
    {
        try {
            $projet = $this->projetService->recalculerAvancement((int) $id);

            return $this->sendSuccessResponse('Avancement recalculé.', new ProjetResource($projet), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function feuillesDeRoute(string|int $id): JsonResponse
    {
        try {
            $feuilles = $this->projetService->getFeuillesDeRoute((int) $id);

            return $this->sendSuccessResponse(
                'Feuilles de route du projet.',
                ProjetResource::collection($feuilles),
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
