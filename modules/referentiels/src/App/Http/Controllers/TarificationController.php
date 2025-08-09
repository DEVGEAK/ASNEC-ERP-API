<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Controllers\Controller;
use Asnec\Referentiels\App\Http\Request\StoreTarificationRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTarificationRequest;
use Asnec\Referentiels\App\Models\Tarification;
use Asnec\Referentiels\App\Services\TarificationService;
use Exception;
use Illuminate\Http\Request;

class TarificationController extends ApiResponse
{
    protected TarificationService $tarificationService;

    public function __construct(TarificationService $tarificationService)
    {
        $this->tarificationService = $tarificationService;
    }
    public function getAllTarifications(): \Illuminate\Http\JsonResponse
    {
        try {
            $tarifications = $this->tarificationService->getAllTarifications();
            return $this->sendSuccessResponse("Tarifications", $tarifications);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getTarificationById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $tarification = $this->tarificationService->getAllTarifications($id);
            return $this->sendSuccessResponse("Tarification", $tarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTarification(StoreTarificationRequest $request): \Illuminate\Http\JsonResponse
    {

        try {
            $tarification = $this->tarificationService->createTarification($request->validated());
            return $this->sendSuccessResponse("Tarification créée", $tarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateTarification(UpdateTarificationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $tarification = $this->tarificationService->updateTarification($request->validated(), $id);
            return $this->sendSuccessResponse("Tarification modifiée", $tarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTarification(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $tarification = $this->tarificationService->deleteTarification($id);
            return $this->sendSuccessResponse("Tarification supprimée", $tarification);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
