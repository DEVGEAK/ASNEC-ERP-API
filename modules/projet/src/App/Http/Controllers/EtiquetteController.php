<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Projet\App\Http\Request\Etiquette\StoreEtiquetteRequest;
use Asnec\Projet\App\Http\Request\Etiquette\UpdateEtiquetteRequest;
use Asnec\Projet\App\Http\Resources\EtiquetteResource;
use Asnec\Projet\App\Interfaces\IEtiquetteService;
use Illuminate\Http\JsonResponse;

class EtiquetteController extends ApiResponse
{
    public function __construct(protected IEtiquetteService $etiquetteService) {}

    public function index(int $projetId): JsonResponse
    {
        try {
            $etiquettes = $this->etiquetteService->lister($projetId);

            return $this->sendSuccessResponse(
                'Liste des étiquettes récupérée.',
                EtiquetteResource::collection($etiquettes),
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreEtiquetteRequest $request): JsonResponse
    {
        try {
            $etiquette = $this->etiquetteService->creer($request->validated());

            return $this->sendSuccessResponse('Étiquette créée avec succès.', new EtiquetteResource($etiquette), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateEtiquetteRequest $request, int $id): JsonResponse
    {
        try {
            $etiquette = $this->etiquetteService->modifier($id, $request->validated());

            return $this->sendSuccessResponse('Étiquette mise à jour.', new EtiquetteResource($etiquette), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->etiquetteService->supprimer($id);

            return $this->sendSuccessResponse('Étiquette supprimée.', ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function attacherATache(int $tacheId, int $etiquetteId): JsonResponse
    {
        try {
            $this->etiquetteService->attacherATache($tacheId, $etiquetteId);

            return $this->sendSuccessResponse('Étiquette attachée à la tâche.', [], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function detacherDeTache(int $tacheId, int $etiquetteId): JsonResponse
    {
        try {
            $this->etiquetteService->detacherDeTache($tacheId, $etiquetteId);

            return $this->sendSuccessResponse('Étiquette détachée de la tâche.', [], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
