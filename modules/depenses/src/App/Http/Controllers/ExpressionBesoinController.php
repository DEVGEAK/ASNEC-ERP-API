<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Controllers\Controller;
use Asnec\Depenses\App\Http\Requests\ExpressionBesoinRequest;
use Asnec\Depenses\App\Interfaces\ExpressionBesoinInterface;
use Asnec\Depenses\App\Services\ExpressionBesoinService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Asnec\Depenses\App\Http\Requests\SearchArchivedExpressionRequest;

class ExpressionBesoinController extends ApiResponse
{
    protected $expressionBesoinService;

    public function __construct(ExpressionBesoinService $expressionBesoinService)
    {
        $this->expressionBesoinService = $expressionBesoinService;
    }

    public function index(): JsonResponse
    {
        try {
            $expressions = $this->expressionBesoinService->getAllExpressionBesoins("demande");
            return $this->sendSuccessResponse("Liste des demandes", $expressions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getExpressionValidate(): JsonResponse
    {
        try {
            $expressions = $this->expressionBesoinService->getAllExpressionBesoins("demande");
            return $this->sendSuccessResponse("Liste des demandes", $expressions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(ExpressionBesoinRequest $request): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->createExpressionBesoin($request->validated(), "demande");
            return $this->sendSuccessResponse("Expression de besoin créée avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(mixed $id): JsonResponse
    {
        try {
            $id = (int) $id;
            $expression = $this->expressionBesoinService->getAllExpressionById($id);
            return $this->sendSuccessResponse("Expression de besoin récupérée avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(ExpressionBesoinRequest $request, int $id): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->updateExpressionBesoin($request->validated(), $id);
            return $this->sendSuccessResponse("Expression de besoin mise à jour avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->expressionBesoinService->deleteExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin supprimée avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(int $id): JsonResponse
    {
        try {
            $expression = $this->expressionBesoinService->validerExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin validée avec succès", $expression);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getExpressionsByWorkflowStatus()
    {
        try {
            $expressions = $this->expressionBesoinService->getExpressionsByWorkflowStatus();
            return $this->sendSuccessResponse("Liste des demandes", $expressions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getArchived(SearchArchivedExpressionRequest $request): JsonResponse
    {
        try {
            $filters = $request->validated();
            $expressions = $this->expressionBesoinService->getArchivedExpressions($filters);
            return $this->sendSuccessResponse("Liste des expressions de besoins archivées", $expressions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function toggleArchive(int $id): JsonResponse
    {
        try {
            $result = $this->expressionBesoinService->toggleArchiveExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin traitée avec succès", $result);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
