<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Http\Requests\StoreConditionsReglementRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateConditionsReglementRequest;
use Asnec\Comptabilite\App\Models\ConditionsReglement;
use Asnec\Comptabilite\App\Services\ConditionsReglementService;
use Exception;
use Illuminate\Http\Request;

class ConditionsReglementController extends ApiResponse
{
    protected ConditionsReglementService $conditionsReglementService;

    public function __construct(ConditionsReglementService $conditionsReglementService)
    {
        $this->conditionsReglementService = $conditionsReglementService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'nombre_jours', 'status', 'fin_mois', 'search']);
            $conditionsReglement = $this->conditionsReglementService->filterConditionsReglement($filters);
            return $this->sendSuccessResponse("Liste des conditions de règlement", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $conditionsReglement = $this->conditionsReglementService->getAllConditionsReglement($id);
            return $this->sendSuccessResponse("Condition de règlement trouvée", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreConditionsReglementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $conditionsReglement = $this->conditionsReglementService->createConditionsReglement($request->validated());
            return $this->sendSuccessResponse("Condition de règlement créée", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateConditionsReglementRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $conditionsReglement = $this->conditionsReglementService->updateConditionsReglement($request->validated(), $id);
            return $this->sendSuccessResponse("Condition de règlement mise à jour", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->conditionsReglementService->deleteConditionsReglement($id);
            return $this->sendSuccessResponse("Condition de règlement supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getStats($id): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->conditionsReglementService->getStats($id);
            return $this->sendSuccessResponse("Statistiques de la condition de règlement", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByName($name): \Illuminate\Http\JsonResponse
    {
        try {
            $conditionsReglement = ConditionsReglement::with(['created_by', 'updated_by'])->byName($name)->get();
            return $this->sendSuccessResponse("Conditions de règlement trouvées", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByNombreJours($jours): \Illuminate\Http\JsonResponse
    {
        try {
            $conditionsReglement = ConditionsReglement::with(['created_by', 'updated_by'])->byNombreJours($jours)->get();
            return $this->sendSuccessResponse("Conditions de règlement trouvées", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByStatus($status): \Illuminate\Http\JsonResponse
    {
        try {
            $conditionsReglement = ConditionsReglement::with(['created_by', 'updated_by'])->byStatus($status)->get();
            return $this->sendSuccessResponse("Conditions de règlement trouvées", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'nombre_jours', 'status', 'fin_mois', 'search']);
            $conditionsReglement = $this->conditionsReglementService->filterConditionsReglement($filters);
            return $this->sendSuccessResponse("Résultats de recherche", $conditionsReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

