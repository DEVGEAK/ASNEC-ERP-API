<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Http\Request\StoreCategorieOpportuniteRequest;
use Asnec\Crm\App\Http\Request\UpdateCategorieOpportuniteRequest;
use Asnec\Crm\App\Services\CategorieOpportuniteService;
use Exception;
use Illuminate\Http\Request;

class CategorieOpportuniteController extends ApiResponse
{
    use AuthUserTrait;

    protected $categorieOpportuniteService;

    public function __construct(CategorieOpportuniteService $categorieOpportuniteService)
    {
        $this->categorieOpportuniteService = $categorieOpportuniteService;
    }

    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = $this->categorieOpportuniteService->getAllCategorieOpportunites();
            return $this->sendSuccessResponse("Liste des catégories d'opportunité", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categorieOpportuniteService->getCategorieOpportunite($id);
            return $this->sendSuccessResponse("Catégorie d'opportunité trouvée", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreCategorieOpportuniteRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categorieOpportuniteService->createCategorieOpportunite($request->validated());
            return $this->sendSuccessResponse("Catégorie d'opportunité créée avec succès", $categorie, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateCategorieOpportuniteRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categorieOpportuniteService->updateCategorieOpportunite($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie d'opportunité mise à jour avec succès", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->categorieOpportuniteService->deleteCategorieOpportunite($id);
            return $this->sendSuccessResponse("Catégorie d'opportunité supprimée avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

