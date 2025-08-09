<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreReductionRequest;
use Asnec\Raa\App\Services\ReductionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReductionController extends ApiResponse
{
    protected ReductionService $reductionService;

    public function __construct(ReductionService $reductionService)
    {
        $this->reductionService = $reductionService;
    }

    public function getAllReductions(): JsonResponse
    {
        try {
            $reductions = $this->reductionService->getAllReductions();

            return $this->sendSuccessResponse('Liste des reductions.', $reductions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getReductionById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $this->reductionService->getAllReductions($id);
            if (!$data) {
                return $this->sendSuccessResponse("Reduction non trouvée", null, 404);
            }
            return $this->sendSuccessResponse("Reduction trouvée", $data);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function createReduction(StoreReductionRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validated();

            $result = $this->reductionService->createReduction(
                $validatedData['reduction'],
                $validatedData['prestations'],
            );
            return $this->sendSuccessResponse('Réception créée avec succès.', $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateReduction($id, StoreReductionRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validated();

            $result = $this->reductionService->updateReduction(
                $id,
                $validatedData['reduction'],
                $validatedData['prestations'],
            );
            return $this->sendSuccessResponse('Réception modifiée avec succès.', $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function approvalReduction($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'motif_acceptation' => 'required|string',
            ]);
            $result = $this->reductionService->approvalReduction($id, $validatedData['motif_acceptation']);
            return $this->sendSuccessResponse('Réduction approuvée avec succès.', $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function rejectReduction($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'motif_refus' => 'required|string',
            ]);

            $result = $this->reductionService->rejectReduction($id, $validatedData['motif_refus']);
            return $this->sendSuccessResponse('Réduction refusée avec succès.', $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
