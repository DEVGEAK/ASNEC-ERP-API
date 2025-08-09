<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreAntVaccinationRequest;
use Asnec\Raa\App\Services\AntecedentVaccinationPatientIntService;
use Illuminate\Http\JsonResponse;

class AntecedentVaccinationController extends ApiResponse
{
    protected AntecedentVaccinationPatientIntService $antecedentVaccinationPatientIntService;

    public function __construct(AntecedentVaccinationPatientIntService $antecedentVaccinationPatientIntService)
    {
        $this->antecedentVaccinationPatientIntService = $antecedentVaccinationPatientIntService;
    }
    public function createVaccinationPatient(
        StoreAntVaccinationRequest $request
    ): JsonResponse {
        try {
            $habitude_vie = $this->antecedentVaccinationPatientIntService->createAntVaccination($request->all());
            return $this->sendSuccessResponse("Antécédent vaccination avec succès", $habitude_vie);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
