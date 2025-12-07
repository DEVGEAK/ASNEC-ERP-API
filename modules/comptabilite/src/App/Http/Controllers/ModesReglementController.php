<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Http\Requests\StoreModesReglementRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateModesReglementRequest;
use Asnec\Comptabilite\App\Models\ModesReglement;
use Asnec\Comptabilite\App\Services\ModesReglementService;
use Exception;
use Illuminate\Http\Request;

class ModesReglementController extends ApiResponse
{
    protected ModesReglementService $modesReglementService;

    public function __construct(ModesReglementService $modesReglementService)
    {
        $this->modesReglementService = $modesReglementService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'type', 'status', 'search']);
            $modesReglement = $this->modesReglementService->filterModesReglement($filters);
            return $this->sendSuccessResponse("Liste des modes de règlement", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $modesReglement = $this->modesReglementService->getAllModesReglement($id);
            return $this->sendSuccessResponse("Mode de règlement trouvé", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreModesReglementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $modesReglement = $this->modesReglementService->createModesReglement($request->validated());
            return $this->sendSuccessResponse("Mode de règlement créé", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateModesReglementRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $modesReglement = $this->modesReglementService->updateModesReglement($request->validated(), $id);
            return $this->sendSuccessResponse("Mode de règlement mis à jour", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->modesReglementService->deleteModesReglement($id);
            return $this->sendSuccessResponse("Mode de règlement supprimé");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getStats($id): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->modesReglementService->getStats($id);
            return $this->sendSuccessResponse("Statistiques du mode de règlement", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByName($name): \Illuminate\Http\JsonResponse
    {
        try {
            $modesReglement = ModesReglement::with(['created_by', 'updated_by', 'journal'])->byName($name)->get();
            return $this->sendSuccessResponse("Modes de règlement trouvés", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $modesReglement = ModesReglement::with(['created_by', 'updated_by', 'journal'])->byType($type)->get();
            return $this->sendSuccessResponse("Modes de règlement trouvés", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByStatus($status): \Illuminate\Http\JsonResponse
    {
        try {
            $modesReglement = ModesReglement::with(['created_by', 'updated_by', 'journal'])->byStatus($status)->get();
            return $this->sendSuccessResponse("Modes de règlement trouvés", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'type', 'status', 'search']);
            $modesReglement = $this->modesReglementService->filterModesReglement($filters);
            return $this->sendSuccessResponse("Résultats de recherche", $modesReglement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

