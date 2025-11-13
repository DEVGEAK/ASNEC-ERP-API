<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Services\FactureService;
use Illuminate\Http\Request;

class FactureController extends ApiResponse
{
    protected FactureService $factureService;

    public function __construct(FactureService $factureService)
    {
        $this->factureService = $factureService;
    }

    public function getAllFactures(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getAllFactures();
            return $this->sendSuccessResponse("Liste des factures", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFactureByID($id): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getAllFactures($id);
            return $this->sendSuccessResponse("Detail d'une facture", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFacturesFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'status',
                'type',
                'taux_applicable',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'reception_id',
                'patient_id',
                'mode_reglement_id',
                'created_by',
                'updated_by',
                'date_start',
                'date_end',
                'proposition_start',
                'proposition_end',
                'montant_min',
                'montant_max',
                'prestation_id',
                'sort_by',
                'sort_order',
            ]);

            $perPage = (int) $request->input('per_page', 20);

            $factures = $this->factureService->getFacturesWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des devis filtrés", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFacturePartiellementPaye(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFacturePartiellementPaye();
            return $this->sendSuccessResponse("Liste des accompptes", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFactureEnAttentePaiement(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFactureEnAttentePaiement();
            return $this->sendSuccessResponse("Detail d'une facture", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFacturePaye(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFacturePaye();
            return $this->sendSuccessResponse("Detail d'une facture", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFactureARembourse(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFactureARembourse();
            return $this->sendSuccessResponse("Detail d'une facture", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
