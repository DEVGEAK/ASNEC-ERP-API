<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreAntHabitudeRequest;
use Asnec\Raa\App\Services\AntecedentHabitudeViePatientIntService;
use Illuminate\Http\JsonResponse;

class AntecedentHabitudeVieController extends ApiResponse
{
    protected AntecedentHabitudeViePatientIntService $antecedentPatientIntService;

    public function __construct(AntecedentHabitudeViePatientIntService $antecedentPatientIntService)
    {
        $this->antecedentPatientIntService = $antecedentPatientIntService;
    }
    public function createHabitudeViePatient(
        StoreAntHabitudeRequest $storeAntHabitudeRequest
    ): JsonResponse {
        try {
            $habitude_vie = $this->antecedentPatientIntService->createHabitudeVie($storeAntHabitudeRequest->all());
            return $this->sendSuccessResponse("Habitude vie crée avec succès", $habitude_vie);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
