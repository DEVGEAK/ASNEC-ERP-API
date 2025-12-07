<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Http\Requests\StoreCategorieTiersRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateCategorieTiersRequest;
use Asnec\Comptabilite\App\Interfaces\ICategorieTiersService;
use Asnec\Comptabilite\App\Models\CategorieTiers;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CategorieTiersController extends ApiResponse
{
    protected ICategorieTiersService $categorieTiersService;

    public function __construct(ICategorieTiersService $categorieTiersService)
    {
        $this->categorieTiersService = $categorieTiersService;
    }

    /**
     * Afficher la liste des catégories tiers
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'search', 'actif']);
            $categories = $this->categorieTiersService->filterCategorieTiers($filters);
            return $this->sendSuccessResponse("Liste des catégories tiers", $categories);
        } catch (Exception $e) {
            Log::error("CategorieTiersController::index - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Afficher une catégorie tiers spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categorieTiersService->getAllCategorieTiers($id);
            return $this->sendSuccessResponse("Catégorie tiers trouvée", $categorie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une nouvelle catégorie tiers
     */
    public function store(StoreCategorieTiersRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categorieTiersService->createCategorieTiers($request->validated());
            return $this->sendSuccessResponse("Catégorie tiers créée avec succès", $categorie, 201);
        } catch (Exception $e) {
            Log::error("CategorieTiersController::store - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour une catégorie tiers
     */
    public function update(UpdateCategorieTiersRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = $this->categorieTiersService->updateCategorieTiers($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie tiers modifiée avec succès", $categorie, 200);
        } catch (Exception $e) {
            Log::error("CategorieTiersController::update - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer une catégorie tiers
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->categorieTiersService->deleteCategorieTiers($id);
            return $this->sendSuccessResponse("Catégorie tiers supprimée avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Obtenir les catégories actives
     */
    public function getActifs(): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = CategorieTiers::actifs()->orderBy('id', 'desc')->get();
            return $this->sendSuccessResponse("Liste des catégories tiers actives", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Toggle le statut actif d'une catégorie
     */
    public function toggleActif($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categorie = CategorieTiers::findOrFail($id);
            $categorie->actif = !$categorie->actif;
            $categorie->save();
            
            return $this->sendSuccessResponse(
                $categorie->actif ? "Catégorie tiers activée" : "Catégorie tiers désactivée",
                $categorie
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

