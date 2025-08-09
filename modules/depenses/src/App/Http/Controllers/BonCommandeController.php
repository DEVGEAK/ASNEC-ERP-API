<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\ExpressionBesoinRequest;
use Asnec\Depenses\App\Http\Requests\AssocierLigneBudgetaireRequest;
use Asnec\Depenses\App\Services\ExpressionBesoinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BonCommandeController extends ApiResponse
{
    protected $expressionBesoinService;

    public function __construct(ExpressionBesoinService $expressionBesoinService)
    {
        $this->expressionBesoinService = $expressionBesoinService;
    }

    public function index(): JsonResponse
    {
        try {
            $expressions = $this->expressionBesoinService->getAllExpressionBesoins("bon-commande");
            return $this->sendSuccessResponse("Liste des bons de commande", $expressions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function listeBonCommandesRecu(): JsonResponse
    {
        try {
            $expressions = $this->expressionBesoinService->getAllBonCommandeReceive();
            return $this->sendSuccessResponse("Liste des bons de commande reçus", $expressions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(ExpressionBesoinRequest $request): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->createExpressionBesoin($request->validated(), "bon-commande");
            return $this->sendSuccessResponse("Bon de commande créé avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(mixed $id): JsonResponse
    {
        try {
            $id = (int) $id;
            $expression = $this->expressionBesoinService->getAllExpressionById($id);
            return $this->sendSuccessResponse("Bon de commande récupéré avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(ExpressionBesoinRequest $request, int $id): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->updateExpressionBesoin($request->validated(), $id);
            return $this->sendSuccessResponse("Bon de commande mis à jour avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->expressionBesoinService->deleteExpressionBesoin($id);
            return $this->sendSuccessResponse("Bon de commande supprimé avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(int $id): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->validerExpressionBesoin($id);
            return $this->sendSuccessResponse("Bon de commande validé avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function associerLigneBudgetaire(AssocierLigneBudgetaireRequest $request): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->associerLigneBudgetaire($request->validated());
            return $this->sendSuccessResponse("Ligne budgétaire associée au bon de commande avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 