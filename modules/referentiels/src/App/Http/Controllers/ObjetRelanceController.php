<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreObjetRelanceRequest;
use Asnec\Referentiels\App\Http\Request\UpdateObjetRelanceRequest;
use Asnec\Referentiels\App\Services\ObjetRelanceService;
use Exception;

class ObjetRelanceController extends ApiResponse
{
    protected ObjetRelanceService $objetRelanceService;

    public function __construct(ObjetRelanceService $objetRelanceService)
    {
        $this->objetRelanceService = $objetRelanceService;
    }

    /**
     * Récupérer tous les objets de relance
     */
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $objetsRelance = $this->objetRelanceService->getAllObjetRelances();
            return $this->sendSuccessResponse("Objets de relance récupérés", $objetsRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer un objet de relance spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = $this->objetRelanceService->getObjetRelanceById($id);
            return $this->sendSuccessResponse("Objet de relance trouvé", $objetRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer un nouvel objet de relance
     */
    public function store(StoreObjetRelanceRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = $this->objetRelanceService->createObjetRelance($request->validated());
            return $this->sendSuccessResponse("Objet de relance créé avec succès", $objetRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour un objet de relance
     */
    public function update(UpdateObjetRelanceRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $objetRelance = $this->objetRelanceService->updateObjetRelance($request->validated(), $id);
            return $this->sendSuccessResponse("Objet de relance mis à jour avec succès", $objetRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer un objet de relance
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->objetRelanceService->deleteObjetRelance($id);
            return $this->sendSuccessResponse("Objet de relance supprimé avec succès", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les objets de relance actifs pour les sélecteurs
     */
    public function getActive(): \Illuminate\Http\JsonResponse
    {
        try {
            $objetsRelance = $this->objetRelanceService->getActiveObjetRelances();
            return $this->sendSuccessResponse("Objets de relance actifs", $objetsRelance);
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
            $objetRelance = $this->objetRelanceService->toggleStatus($id);
            $status = $objetRelance->actif ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Objet de relance {$status} avec succès", $objetRelance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les statistiques des objets de relance
     */
    public function getStatistics(): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->objetRelanceService->getStatistics();
            return $this->sendSuccessResponse("Statistiques des objets de relance", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}