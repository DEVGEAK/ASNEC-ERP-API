<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Http\Requests\StoreMoyenPaiementRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateMoyenPaiementRequest;
use Asnec\Comptabilite\App\Models\MoyenPaiement;
use Asnec\Comptabilite\App\Services\MoyenPaiementService;
use Exception;
use Illuminate\Http\Request;

class MoyenPaiementController extends ApiResponse
{
    protected MoyenPaiementService $moyenPaiementService;

    public function __construct(MoyenPaiementService $moyenPaiementService)
    {
        $this->moyenPaiementService = $moyenPaiementService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'status', 'journal_id', 'search']);
            $moyenPaiement = $this->moyenPaiementService->filterMoyenPaiement($filters);
            return $this->sendSuccessResponse("Liste des moyens de paiement", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $moyenPaiement = $this->moyenPaiementService->getAllMoyenPaiement($id);
            return $this->sendSuccessResponse("Moyen de paiement trouvé", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreMoyenPaiementRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $moyenPaiement = $this->moyenPaiementService->createMoyenPaiement($request->validated());
            return $this->sendSuccessResponse("Moyen de paiement créé", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateMoyenPaiementRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $moyenPaiement = $this->moyenPaiementService->updateMoyenPaiement($request->validated(), $id);
            return $this->sendSuccessResponse("Moyen de paiement mis à jour", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->moyenPaiementService->deleteMoyenPaiement($id);
            return $this->sendSuccessResponse("Moyen de paiement supprimé");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getStats($id): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->moyenPaiementService->getStats($id);
            return $this->sendSuccessResponse("Statistiques du moyen de paiement", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByName($name): \Illuminate\Http\JsonResponse
    {
        try {
            $moyenPaiement = MoyenPaiement::with(['created_by', 'updated_by', 'journal'])->byName($name)->get();
            return $this->sendSuccessResponse("Moyens de paiement trouvés", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByStatus($status): \Illuminate\Http\JsonResponse
    {
        try {
            $moyenPaiement = MoyenPaiement::with(['created_by', 'updated_by', 'journal'])->byStatus($status)->get();
            return $this->sendSuccessResponse("Moyens de paiement trouvés", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['name', 'status', 'journal_id', 'search']);
            $moyenPaiement = $this->moyenPaiementService->filterMoyenPaiement($filters);
            return $this->sendSuccessResponse("Résultats de recherche", $moyenPaiement);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

