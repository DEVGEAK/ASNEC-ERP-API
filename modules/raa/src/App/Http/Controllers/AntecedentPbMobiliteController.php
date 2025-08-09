<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StorePbMobiliteRequest;
use Asnec\Raa\App\Services\AntecedentPbMobilitePatientIntService;
use Illuminate\Http\JsonResponse;

class AntecedentPbMobiliteController extends ApiResponse
{
    protected AntecedentPbMobilitePatientIntService $antecedentPbMobilitePatientIntService;

    public function __construct(AntecedentPbMobilitePatientIntService $antecedentPbMobilitePatientIntService)
    {
        $this->antecedentPbMobilitePatientIntService = $antecedentPbMobilitePatientIntService;
    }
    public function createPbMobilitePatient(
        StorePbMobiliteRequest $request
    ): JsonResponse {
        try {
            $habitude_vie = $this->antecedentPbMobilitePatientIntService->createPbMobilite($request->all());
            return $this->sendSuccessResponse("Antécédent Pb Mobilité avec succès", $habitude_vie);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
