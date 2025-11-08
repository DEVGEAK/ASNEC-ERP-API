<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Http\Request\StoreRaisonGagneRequest;
use Asnec\Crm\App\Http\Request\UpdateRaisonGagneRequest;
use Asnec\Crm\App\Services\RaisonGagneService;
use Exception;

class RaisonGagneController extends ApiResponse
{
    protected RaisonGagneService $raisonGagneService;

    public function __construct(RaisonGagneService $raisonGagneService)
    {
        $this->raisonGagneService = $raisonGagneService;
    }

    /**
     * Récupérer toutes les raisons de gain
     */
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonsGagne = $this->raisonGagneService->getAllRaisonsGagne();
            return $this->sendSuccessResponse("Raisons de gain récupérées", $raisonsGagne);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer une raison de gain spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonGagne = $this->raisonGagneService->getRaisonGagneById($id);
            return $this->sendSuccessResponse("Raison de gain trouvée", $raisonGagne);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer une nouvelle raison de gain
     */
    public function store(StoreRaisonGagneRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonGagne = $this->raisonGagneService->createRaisonGagne($request->validated());
            return $this->sendSuccessResponse("Raison de gain créée avec succès", $raisonGagne);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour une raison de gain
     */
    public function update(UpdateRaisonGagneRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonGagne = $this->raisonGagneService->updateRaisonGagne($request->validated(), $id);
            return $this->sendSuccessResponse("Raison de gain mise à jour avec succès", $raisonGagne);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer une raison de gain
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->raisonGagneService->deleteRaisonGagne($id);
            return $this->sendSuccessResponse("Raison de gain supprimée avec succès", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les raisons de gain actives pour les sélecteurs
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $raisonsGagne = $this->raisonGagneService->getActiveRaisonsGagne();
            return $this->sendSuccessResponse("Raisons de gain actives", $raisonsGagne);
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
            $raisonGagne = $this->raisonGagneService->toggleStatus($id);
            $status = $raisonGagne->actif ? 'activée' : 'désactivée';
            return $this->sendSuccessResponse("Raison de gain {$status} avec succès", $raisonGagne);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les statistiques des raisons de gain
     */
    public function getStatistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->raisonGagneService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des raisons de gain", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}

