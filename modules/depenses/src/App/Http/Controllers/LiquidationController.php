<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\LiquidationRequest;
use Asnec\Depenses\App\Services\LiquidationService;
use Illuminate\Http\JsonResponse;

class LiquidationController extends ApiResponse
{
    protected $liquidationService;

    public function __construct(LiquidationService $liquidationService)
    {
        $this->liquidationService = $liquidationService;
    }

    public function index(): JsonResponse
    {
        try {
            $liquidations = $this->liquidationService->getAllLiquidations();
            return $this->sendSuccessResponse("Liste des liquidations", $liquidations);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getLiquidationsByDepartmentId(): JsonResponse
    {
        try {
            $liquidations = $this->liquidationService->getAllLiquidationsByDepartmentId();
            return $this->sendSuccessResponse("Liste des liquidations", $liquidations);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(LiquidationRequest $request): JsonResponse
    {
        try {
            $liquidation = $this->liquidationService->createLiquidation($request->validated());
            return $this->sendSuccessResponse("Liquidation créée avec succès", $liquidation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(mixed $id): JsonResponse
    {
        try {
            $id = (int) $id;
            $liquidation = $this->liquidationService->getLiquidationById($id);
            return $this->sendSuccessResponse("Liquidation récupérée avec succès", $liquidation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(LiquidationRequest $request, int $id): JsonResponse
    {
        try {
            $liquidation = $this->liquidationService->updateLiquidation($request->validated(), $id);
            return $this->sendSuccessResponse("Liquidation mise à jour avec succès", $liquidation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->liquidationService->deleteLiquidation($id);
            return $this->sendSuccessResponse("Liquidation supprimée avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(int $id): JsonResponse
    {
        try {
            $liquidation = $this->liquidationService->validerLiquidation($id);
            return $this->sendSuccessResponse("Liquidation validée avec succès", $liquidation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function rejeter(int $id): JsonResponse
    {
        try {
            $liquidation = $this->liquidationService->rejeterLiquidation($id);
            return $this->sendSuccessResponse("Liquidation rejetée avec succès", $liquidation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 