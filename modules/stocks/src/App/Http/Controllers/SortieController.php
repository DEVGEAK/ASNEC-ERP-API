<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Stocks\App\Http\Request\StoreSortieRequest;
use Asnec\Stocks\App\Http\Request\UpdateSortieRequest;
use Asnec\Stocks\App\Models\Sortie;
use Asnec\Stocks\App\Services\SortieService;
use Exception;
use Illuminate\Http\Request;

class SortieController extends ApiResponse
{
    protected SortieService $sortieService;

    public function __construct(SortieService $sortieService)
    {
        $this->sortieService = $sortieService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'type_sortie', 'statut', 'etat', 'id_entrepot_origine', 'id_tiers_destination', 
                'date_debut', 'date_fin', 'search'
            ]);
            $sorties = $this->sortieService->filterSorties($filters);
            return $this->sendSuccessResponse("Liste des sorties", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $sortie = $this->sortieService->getAllSorties($id);
            return $this->sendSuccessResponse("Sortie trouvée", $sortie);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreSortieRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $sortie = $this->sortieService->createSortie($request->validated());
            return $this->sendSuccessResponse("Sortie créée", $sortie);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateSortieRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $sortie = $this->sortieService->updateSortie($request->validated(), $id);
            return $this->sendSuccessResponse("Sortie modifiée", $sortie);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->sortieService->cancelSortie($id);
            return $this->sendSuccessResponse("Sortie supprimée", $result);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByType($type);
            return $this->sendSuccessResponse("Sorties par type", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByStatut($statut);
            return $this->sendSuccessResponse("Sorties par statut", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByEtat($etat): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByEtat($etat);
            return $this->sendSuccessResponse("Sorties par état", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByEntrepotOrigine($entrepotId): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByEntrepotOrigine($entrepotId);
            return $this->sendSuccessResponse("Sorties par entrepôt d'origine", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByTiersDestination($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByTiersDestination($tiersId);
            return $this->sendSuccessResponse("Sorties par tiers de destination", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByChantier($chantierId): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByChantier($chantierId);
            return $this->sendSuccessResponse("Sorties par chantier", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByEntrepotDestination($entrepotId): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByEntrepotDestination($entrepotId);
            return $this->sendSuccessResponse("Sorties par entrepôt de destination", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByExpressionBesoin($expressionBesoinId): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByExpressionBesoin($expressionBesoinId);
            return $this->sendSuccessResponse("Sorties par expression de besoin", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getValidated(): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getValidatedSorties();
            return $this->sendSuccessResponse("Sorties validées", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getBrouillons(): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getBrouillonSorties();
            return $this->sendSuccessResponse("Sorties en brouillon", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getImmediat(): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getImmediatSorties();
            return $this->sendSuccessResponse("Sorties immédiates", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getProgramme(): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getProgrammeSorties();
            return $this->sendSuccessResponse("Sorties programmées", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function validate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $sortie = $this->sortieService->validateSortie($id);
            return $this->sendSuccessResponse("Sortie validée", $sortie);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function checkStock($id): \Illuminate\Http\JsonResponse
    {
        try {
            $stockDisponible = $this->sortieService->checkStockDisponible($id);
            return $this->sendSuccessResponse("Vérification du stock", ['stock_disponible' => $stockDisponible]);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByCommande($commandeId): \Illuminate\Http\JsonResponse
    {
        try {
            $sorties = $this->sortieService->getSortiesByCommande($commandeId);
            return $this->sendSuccessResponse("Sorties par commande", $sorties);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}