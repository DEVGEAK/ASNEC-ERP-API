<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Services\RessourceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RessourceController extends ApiResponse
{
    protected $ressourceService;

    public function __construct(RessourceService $ressourceService)
    {
        $this->ressourceService = $ressourceService;
    }

    public function index(): JsonResponse
    {
        try {
            $ressources = $this->ressourceService->getAllRessources();
            return $this->sendSuccessResponse('Liste des ressources', $ressources);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $ressource = $this->ressourceService->getRessourceById($id);
            return $this->sendSuccessResponse('Détails de la ressource', $ressource);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:ressources',
                'description' => 'nullable|string',
                'status' => 'boolean',
                'categorie_ressource_id' => 'required|exists:categorie_ressources,id'
            ]);

            $ressource = $this->ressourceService->createRessource($validated);
            return $this->sendSuccessResponse('Ressource créée avec succès', $ressource);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'string|max:255|unique:ressources,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
                'categorie_ressource_id' => 'exists:categorie_ressources,id'
            ]);

            $ressource = $this->ressourceService->updateRessource($id, $validated);
            return $this->sendSuccessResponse('Ressource mise à jour avec succès', $ressource);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $this->ressourceService->deleteRessource($id);
            return $this->sendSuccessResponse('Ressource supprimée avec succès');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 