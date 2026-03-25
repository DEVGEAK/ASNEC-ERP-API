<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Projet\App\Http\Request\Phase\StorePhaseRequest;
use Asnec\Projet\App\Http\Request\Phase\UpdatePhaseRequest;
use Asnec\Projet\App\Http\Request\Phase\ReordonnerPhasesRequest;
use Asnec\Projet\App\Http\Resources\PhaseResource;
use Asnec\Projet\App\Interfaces\IPhaseService;
use Illuminate\Http\JsonResponse;

class PhaseController extends ApiResponse
{
    public function __construct(protected IPhaseService $phaseService) {}

    public function index(int $projetId): JsonResponse
    {
        try {
            $phases = $this->phaseService->lister($projetId);

            return $this->sendSuccessResponse(
                'Liste des phases récupérée.',
                PhaseResource::collection($phases),
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $phase = $this->phaseService->getById($id);

            if (!$phase) {
                return $this->sendErrorResponse('Phase introuvable.', [], 404);
            }

            return $this->sendSuccessResponse('Détails de la phase.', new PhaseResource($phase), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StorePhaseRequest $request): JsonResponse
    {
        try {
            $phase = $this->phaseService->creer($request->validated());

            return $this->sendSuccessResponse('Phase créée avec succès.', new PhaseResource($phase), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdatePhaseRequest $request, int $id): JsonResponse
    {
        try {
            $phase = $this->phaseService->modifier($id, $request->validated());

            return $this->sendSuccessResponse('Phase mise à jour.', new PhaseResource($phase), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->phaseService->supprimer($id);

            return $this->sendSuccessResponse('Phase supprimée.', ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function reordonner(ReordonnerPhasesRequest $request, int $projetId): JsonResponse
    {
        try {
            $this->phaseService->reordonner($projetId, $request->input('ordre'));

            return $this->sendSuccessResponse('Phases réordonnées avec succès.', [], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
