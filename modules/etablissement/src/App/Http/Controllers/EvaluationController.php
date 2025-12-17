<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StoreEvaluationRequest;
use Asnec\Etablissement\App\Http\Request\UpdateEvaluationRequest;
use Asnec\Etablissement\App\Services\EvaluationService;
use Exception;
use Illuminate\Http\Request;

class EvaluationController extends ApiResponse
{
    protected EvaluationService $evaluationService;

    public function __construct(EvaluationService $evaluationService)
    {
        $this->evaluationService = $evaluationService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $evaluations = $this->evaluationService->getAllEvaluations();
            return $this->sendSuccessResponse("Liste des évaluations", $evaluations);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $evaluation = $this->evaluationService->getAllEvaluations($id);
            return $this->sendSuccessResponse("Évaluation trouvée", $evaluation);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreEvaluationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $evaluation = $this->evaluationService->createEvaluation($request->validated());
            return $this->sendSuccessResponse("Évaluation créée", $evaluation);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateEvaluationRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $evaluation = $this->evaluationService->updateEvaluation($request->validated(), $id);
            return $this->sendSuccessResponse("Évaluation modifiée", $evaluation);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->evaluationService->deleteEvaluation($id);
            return $this->sendSuccessResponse("Évaluation supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

