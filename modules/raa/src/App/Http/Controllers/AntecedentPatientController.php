<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreAntecedentRequest;
use Asnec\Raa\App\Services\AntecedentPatientIntService;
use Illuminate\Http\JsonResponse;

class AntecedentPatientController extends ApiResponse
{
    protected AntecedentPatientIntService $antecedentPatientIntService;

    public function __construct(AntecedentPatientIntService $antecedentPatientIntService)
    {
        $this->antecedentPatientIntService = $antecedentPatientIntService;
    }
    public function createAntecdentPatient(StoreAntecedentRequest $request): JsonResponse {
        try {
            $validated = $request->validated();
            $patient = $this->antecedentPatientIntService->createAntecedentPatient(
                $validated['antecedent'] ?? [],
                $validated['ordonnances'] ?? []
            );

            return $this->sendSuccessResponse(
                'Antécédent patient créé avec succès',
                $patient,
                201
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
