<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StorePrestationTarificationRequest;
use Asnec\Referentiels\App\Http\Request\UpdatePrestationTarificationRequest;
use Asnec\Referentiels\App\Services\PrestationTarificationService;
use Exception;

class PrestationTarificationController extends ApiResponse
{
    protected PrestationTarificationService $prestationTarificationService;

    public function __construct(PrestationTarificationService $prestationTarificationService)
    {
        $this->prestationTarificationService = $prestationTarificationService;
    }

    public function getAllPrestationTarifications(): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarifications = $this->prestationTarificationService->getAllPrestationTarifications();
            return $this->sendSuccessResponse("Prestation tarifications", $prestationTarifications);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPrestationTarificationById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarification = $this->prestationTarificationService->getAllPrestationTarifications($id);
            return $this->sendSuccessResponse("Prestation tarification", $prestationTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createPrestationTarification(StorePrestationTarificationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarification = $this->prestationTarificationService->createPrestationTarification($request->validated());
            return $this->sendSuccessResponse("Prestation tarification créée", $prestationTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updatePrestationTarification(UpdatePrestationTarificationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarification = $this->prestationTarificationService->updatePrestationTarification($request->validated(), $id);
            return $this->sendSuccessResponse("Prestation tarification modifiée", $prestationTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deletePrestationTarification(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarification = $this->prestationTarificationService->deletePrestationTarification($id);
            return $this->sendSuccessResponse("Prestation tarification supprimée", $prestationTarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPrestationTarificationsByPrestation(int $prestationId): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarifications = $this->prestationTarificationService->getPrestationTarificationsByPrestation($prestationId);
            return $this->sendSuccessResponse("Prestation tarifications par prestation", $prestationTarifications);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPrestationTarificationsByTarification(int $tarificationId): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarifications = $this->prestationTarificationService->getPrestationTarificationsByTarification($tarificationId);
            return $this->sendSuccessResponse("Prestation tarifications par tarification", $prestationTarifications);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActivePrestationTarifications(): \Illuminate\Http\JsonResponse
    {
        try {
            $prestationTarifications = $this->prestationTarificationService->getActivePrestationTarifications();
            return $this->sendSuccessResponse("Prestation tarifications actives", $prestationTarifications);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
