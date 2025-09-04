<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreVersionTarificationRequest;
use Asnec\Referentiels\App\Http\Request\UpdateVersionTarificationRequest;
use Asnec\Referentiels\App\Services\VersionTarificationService;
use Exception;

class VersionTarificationController extends ApiResponse
{
    protected VersionTarificationService $versionTarificationService;

    public function __construct(VersionTarificationService $versionTarificationService)
    {
        $this->versionTarificationService = $versionTarificationService;
    }

    public function getAllVersionTarifications(): \Illuminate\Http\JsonResponse
    {
        try {
            $versionTarifications = $this->versionTarificationService->getAllVersionTarifications();
            return $this->sendSuccessResponse("Versions de tarification", $versionTarifications);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getVersionTarificationById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionTarification = $this->versionTarificationService->getAllVersionTarifications($id);
            return $this->sendSuccessResponse("Version de tarification", $versionTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createVersionTarification(StoreVersionTarificationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $versionTarification = $this->versionTarificationService->createVersionTarification($request->validated());
            return $this->sendSuccessResponse("Version de tarification créée", $versionTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateVersionTarification(UpdateVersionTarificationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionTarification = $this->versionTarificationService->updateVersionTarification($request->validated(), $id);
            return $this->sendSuccessResponse("Version de tarification modifiée", $versionTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteVersionTarification(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionTarification = $this->versionTarificationService->deleteVersionTarification($id);
            return $this->sendSuccessResponse("Version de tarification supprimée", $versionTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDetails(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $versionTarification = $this->versionTarificationService->getVersionWithTarificationsAndPrestations($id);
            return $this->sendSuccessResponse("Détails de la version de tarification", $versionTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
