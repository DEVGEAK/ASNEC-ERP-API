<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Http\Requests\InitialisationBudgetRequest;
use Asnec\Budgetaire\App\Services\InitialisationBudgetService;
use Illuminate\Http\JsonResponse;
use Exception;

class InitialisationBudgetController extends ApiResponse
{
    protected $budgetService;

    public function __construct(InitialisationBudgetService $budgetService)
    {
        $this->budgetService = $budgetService;
    }

    public function index(): JsonResponse
    {
        try {
            $budgets = $this->budgetService->getAllBudgets();
            return $this->sendSuccessResponse("Liste des budgets", $budgets);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(InitialisationBudgetRequest $request): JsonResponse
    {
        try {
            $budget = $this->budgetService->createBudget($request->validated());
            return $this->sendSuccessResponse("Budget créé avec succès", $budget);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $budget = $this->budgetService->getBudgetById($id);
            return $this->sendSuccessResponse("Detail du budget", $budget);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(InitialisationBudgetRequest $request, $id): JsonResponse
    {
        try {
            $budget = $this->budgetService->updateBudget($id, $request->validated());
            return $this->sendSuccessResponse("Budget mise à jour avec succès", $budget);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function validateBudget($id): JsonResponse
    {
        try {
            $budget = $this->budgetService->validateBudget($id);
            return $this->sendSuccessResponse("Budget validé avec succès", $budget);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $budget = $this->budgetService->deleteBudget($id);
            return $this->sendSuccessResponse("Budget Supprimé avec succès", $budget);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function closeBudget($id): JsonResponse
    {
        try {
            $budget = $this->budgetService->closeBudget($id);
            return $this->sendSuccessResponse("Budget clôturé avec succès", $budget);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateCompteBancaireSolde($id): JsonResponse
    {
        try {
            $result = $this->budgetService->updateCompteBancaireSolde($id);
            return $this->sendSuccessResponse("Soldes des comptes bancaires mis à jour avec succès", $result);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
