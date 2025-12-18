<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StorePeriodeRequest;
use Asnec\Etablissement\App\Http\Request\UpdatePeriodeRequest;
use Asnec\Etablissement\App\Services\PeriodeService;
use Exception;
use Illuminate\Http\Request;

class PeriodeController extends ApiResponse
{
    protected PeriodeService $periodeService;

    public function __construct(PeriodeService $periodeService)
    {
        $this->periodeService = $periodeService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $periodes = $this->periodeService->getAllPeriodes();
            return $this->sendSuccessResponse("Liste des périodes", $periodes);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $periode = $this->periodeService->getAllPeriodes($id);
            return $this->sendSuccessResponse("Période trouvée", $periode);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StorePeriodeRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $periode = $this->periodeService->createPeriode($request->validated());
            return $this->sendSuccessResponse("Période créée", $periode);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdatePeriodeRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $periode = $this->periodeService->updatePeriode($request->validated(), $id);
            return $this->sendSuccessResponse("Période modifiée", $periode);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->periodeService->deletePeriode($id);
            return $this->sendSuccessResponse("Période supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

