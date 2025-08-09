<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Services\FactureService;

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
