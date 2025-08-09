<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Services\AdmissionService;
use Exception;
use Illuminate\Http\Request;

class AdmissionController extends ApiResponse
{
    protected AdmissionService $admissionService;

    public function __construct(AdmissionService $admissionService)
    {
        $this->admissionService = $admissionService;
    }

    public function getAdmissionsByDepartment()
    {
        try {
            $admissions = $this->admissionService->getAdmissionsByDepartment();
            if (empty($admissions) || $admissions->isEmpty()) {
                return $this->sendSuccessResponse("Aucune admission trouvée pour vos départements.", []);
            }
            return $this->sendSuccessResponse("Liste des admissions pour vos départements", $admissions);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id)
    {
        try {
            $admission = $this->admissionService->show($id);
            return $this->sendSuccessResponse("Admission trouvée", $admission);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}