<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StorePbSensorielRequest;
use Asnec\Raa\App\Services\AntecedentPbSensorielPatientIntService;
use Illuminate\Http\JsonResponse;

class AntecedentPbSensorielController extends ApiResponse
{
    protected AntecedentPbSensorielPatientIntService $antecedentPbSensorielPatientIntService;

    public function __construct(AntecedentPbSensorielPatientIntService $antecedentPbSensorielPatientIntService)
    {
        $this->antecedentPbSensorielPatientIntService = $antecedentPbSensorielPatientIntService;
    }
    public function createPbSensorielPatient(
        StorePbSensorielRequest $request
    ): JsonResponse {
        try {
            $data = $this->antecedentPbSensorielPatientIntService->createPbSensoriel($request->all());
            return $this->sendSuccessResponse("Antécédent Pb Sensoriel avec succès", $data);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
