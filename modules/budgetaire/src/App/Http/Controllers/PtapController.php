<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Budgetaire\App\Http\Requests\CreatePtapRequest;
use Asnec\Budgetaire\App\Http\Requests\UpdatePtapRequest;
use Asnec\Budgetaire\App\Interfaces\PtapInterface;
use Asnec\Budgetaire\App\Services\PtapService;
use Illuminate\Http\JsonResponse;

class PtapController extends ApiResponse
{
    protected $ptapService;

    public function __construct(PtapService $ptapService)
    {
        $this->ptapService = $ptapService;
    }
    public function index(): JsonResponse
    {
        try {
            $ptap = $this->ptapService->getAllPtap();
            return $this->sendSuccessResponse("Liste des PTAP récupérée avec succès", $ptap);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $ptap = $this->ptapService->getPtapById($id);
            return $this->sendSuccessResponse("PTAP récupéré avec succès", $ptap);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllElementAction(): JsonResponse
    {
        try {
            $ptap = $this->ptapService->getAllElementAction();
            return $this->sendSuccessResponse("Liste des actions planifiées", $ptap);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllElementActionById(int $id): JsonResponse
    {
        try {
            $ptap = $this->ptapService->getAllElementActionById($id);
            return $this->sendSuccessResponse("Action récuépé", $ptap);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function create(CreatePtapRequest $request): JsonResponse
    {
        try {
            $ptap = $this->ptapService->createPtap($request->validated());
            return $this->sendSuccessResponse("PTAP créé avec succès", $ptap);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdatePtapRequest $request, int $id): JsonResponse
    {
        try {
            $ptap = $this->ptapService->updatePtap($request->validated(), $id);
            return $this->sendSuccessResponse("PTAP mis à jour avec succès", $ptap);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function delete(int $id): JsonResponse
    {
        try {
            $this->ptapService->deletePtap($id);
            return $this->sendSuccessResponse("PTAP supprimé avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
