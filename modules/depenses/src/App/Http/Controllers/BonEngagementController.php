<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\BonEngagementRequest;
use Asnec\Depenses\App\Services\BonEngagementService;
use Illuminate\Http\JsonResponse;

class BonEngagementController extends ApiResponse
{
    protected $bonEngagementService;

    public function __construct(BonEngagementService $bonEngagementService)
    {
        $this->bonEngagementService = $bonEngagementService;
    }

    public function index(): JsonResponse
    {
        try {
            $bonsEngagement = $this->bonEngagementService->getAllBonEngagements();
            return $this->sendSuccessResponse("Liste des bons d'engagement", $bonsEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getBonEngagementsByDepartmentId(): JsonResponse
    {
        try {
            $bonsEngagement = $this->bonEngagementService->getAllBonEngagementsByDepartmentId();
            return $this->sendSuccessResponse("Liste des bons d'engagement", $bonsEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getBonEngagementsFinalValidation(): JsonResponse
    {
        try {
            $bonsEngagement = $this->bonEngagementService->getAllBonEngagementsFinalValidation();
            return $this->sendSuccessResponse("Liste des bons d'engagement validés finalement", $bonsEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(BonEngagementRequest $request): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->createBonEngagement($request->validated());
            return $this->sendSuccessResponse("Bon d'engagement créé avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(mixed $id): JsonResponse
    {
        try {
            $id = (int) $id;
            $bonEngagement = $this->bonEngagementService->getBonEngagementById($id);
            return $this->sendSuccessResponse("Bon d'engagement récupéré avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(BonEngagementRequest $request, int $id): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->updateBonEngagement($request->validated(), $id);
            return $this->sendSuccessResponse("Bon d'engagement mis à jour avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->bonEngagementService->deleteBonEngagement($id);
            return $this->sendSuccessResponse("Bon d'engagement supprimé avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(int $id): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->validerBonEngagement($id);
            return $this->sendSuccessResponse("Bon d'engagement validé avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function rejeter(int $id): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->rejeterBonEngagement($id);
            return $this->sendSuccessResponse("Bon d'engagement rejeté avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function finalValidation(int $id): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->finalValidation($id);
            return $this->sendSuccessResponse("Validation finale du bon d'engagement effectuée avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function archiver(int $id): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->archiverBonEngagement($id);
            return $this->sendSuccessResponse("Bon d'engagement archivé avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function desarchiver(int $id): JsonResponse
    {
        try {
            $bonEngagement = $this->bonEngagementService->desarchiverBonEngagement($id);
            return $this->sendSuccessResponse("Bon d'engagement désarchivé avec succès", $bonEngagement);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 