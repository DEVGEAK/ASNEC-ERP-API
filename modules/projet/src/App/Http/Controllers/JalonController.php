<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Projet\App\Http\Request\Jalon\StoreJalonRequest;
use Asnec\Projet\App\Http\Request\Jalon\UpdateJalonRequest;
use Asnec\Projet\App\Http\Resources\JalonResource;
use Asnec\Projet\App\Interfaces\IJalonService;
use Illuminate\Http\JsonResponse;

class JalonController extends ApiResponse
{
    public function __construct(protected IJalonService $jalonService) {}

    public function index(int $projetId): JsonResponse
    {
        try {
            $jalons = $this->jalonService->lister($projetId);

            return $this->sendSuccessResponse(
                'Liste des jalons récupérée.',
                JalonResource::collection($jalons),
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $jalon = $this->jalonService->getById($id);

            if (!$jalon) {
                return $this->sendErrorResponse('Jalon introuvable.', [], 404);
            }

            return $this->sendSuccessResponse('Détails du jalon.', new JalonResource($jalon), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreJalonRequest $request): JsonResponse
    {
        try {
            $jalon = $this->jalonService->creer($request->validated());

            return $this->sendSuccessResponse('Jalon créé avec succès.', new JalonResource($jalon), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateJalonRequest $request, int $id): JsonResponse
    {
        try {
            $jalon = $this->jalonService->modifier($id, $request->validated());

            return $this->sendSuccessResponse('Jalon mis à jour.', new JalonResource($jalon), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->jalonService->supprimer($id);

            return $this->sendSuccessResponse('Jalon supprimé.', ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function marquerAtteint(int $id): JsonResponse
    {
        try {
            $jalon = $this->jalonService->marquerAtteint($id);

            return $this->sendSuccessResponse('Jalon marqué comme atteint.', new JalonResource($jalon), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function marquerManque(int $id): JsonResponse
    {
        try {
            $jalon = $this->jalonService->marquerManque($id);

            return $this->sendSuccessResponse('Jalon marqué comme manqué.', new JalonResource($jalon), 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
