<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Http\Request\StoreRaisonPerteRequest;
use Asnec\Crm\App\Http\Request\UpdateRaisonPerteRequest;
use Asnec\Crm\App\Services\RaisonPerteService;
use Exception;

class RaisonPerteController extends ApiResponse
{
    protected RaisonPerteService $raisonPerteService;

    public function __construct(RaisonPerteService $raisonPerteService)
    {
        $this->raisonPerteService = $raisonPerteService;
    }

    /**
     * Récupérer toutes les raisons de perte
     */
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonsPerte = $this->raisonPerteService->getAllRaisonsPerte();
            return $this->sendSuccessResponse("Raisons de perte récupérées", $raisonsPerte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer une raison de perte spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonPerte = $this->raisonPerteService->getRaisonPerteById($id);
            return $this->sendSuccessResponse("Raison de perte trouvée", $raisonPerte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer une nouvelle raison de perte
     */
    public function store(StoreRaisonPerteRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonPerte = $this->raisonPerteService->createRaisonPerte($request->validated());
            return $this->sendSuccessResponse("Raison de perte créée avec succès", $raisonPerte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour une raison de perte
     */
    public function update(UpdateRaisonPerteRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonPerte = $this->raisonPerteService->updateRaisonPerte($request->validated(), $id);
            return $this->sendSuccessResponse("Raison de perte mise à jour avec succès", $raisonPerte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer une raison de perte
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->raisonPerteService->deleteRaisonPerte($id);
            return $this->sendSuccessResponse("Raison de perte supprimée avec succès", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les raisons de perte actives pour les sélecteurs
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonsPerte = $this->raisonPerteService->getActiveRaisonsPerte();
            return $this->sendSuccessResponse("Raisons de perte actives", $raisonsPerte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Basculer le statut actif/inactif
     */
    public function toggleStatus($id): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonPerte = $this->raisonPerteService->toggleStatus($id);
            $status = $raisonPerte->actif ? 'activée' : 'désactivée';
            return $this->sendSuccessResponse("Raison de perte {$status} avec succès", $raisonPerte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les statistiques des raisons de perte
     */
    public function getStatistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->raisonPerteService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des raisons de perte", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}
