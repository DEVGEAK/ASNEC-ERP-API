<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Services\CategorieRessourceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategorieRessourceController extends ApiResponse
{
    protected $categorieRessourceService;

    public function __construct(CategorieRessourceService $categorieRessourceService)
    {
        $this->categorieRessourceService = $categorieRessourceService;
    }

    public function index(): JsonResponse
    {
        try {
            $categories = $this->categorieRessourceService->getAllCategories();
            return $this->sendSuccessResponse('Liste des catégories de ressources', $categories);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $category = $this->categorieRessourceService->getCategoryById($id);
            return $this->sendSuccessResponse('Détails de la catégorie de ressource', $category);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:categorie_ressources',
                'description' => 'nullable|string',
                'status' => 'boolean'
            ]);

            $category = $this->categorieRessourceService->createCategory($validated);
            return $this->sendSuccessResponse('Catégorie de ressource créée avec succès', $category);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'string|max:255|unique:categorie_ressources,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean'
            ]);

            $category = $this->categorieRessourceService->updateCategory($id, $validated);
            return $this->sendSuccessResponse('Catégorie de ressource mise à jour avec succès', $category);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $this->categorieRessourceService->deleteCategory($id);
            return $this->sendSuccessResponse('Catégorie de ressource supprimée avec succès');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 