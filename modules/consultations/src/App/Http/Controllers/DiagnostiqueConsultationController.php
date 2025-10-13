<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Consultations\App\Http\Request\StoreDiagnostiqueConsultationRequest;
use Asnec\Consultations\App\Http\Request\UpdateDiagnostiqueConsultationRequest;
use Asnec\Consultations\App\Services\DiagnostiqueConsultationService;
use Exception;

class DiagnostiqueConsultationController extends ApiResponse
{
    protected DiagnostiqueConsultationService $diagnostiqueConsultationService;

    public function __construct(DiagnostiqueConsultationService $diagnostiqueConsultationService)
    {
        $this->diagnostiqueConsultationService = $diagnostiqueConsultationService;
    }

    public function getAllDiagnostiques()
    {
        try {
            $diagnostiques = $this->diagnostiqueConsultationService->getAllDiagnostiques();
            return $this->sendSuccessResponse("Liste des diagnostics", $diagnostiques);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getDiagnostiqueById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $diagnostique = $this->diagnostiqueConsultationService->getDiagnostiqueById($id);
            return $this->sendSuccessResponse("Diagnostic trouvé", $diagnostique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createDiagnostique(StoreDiagnostiqueConsultationRequest $request)
    {
        try {
            $data = $request->validated();
            $diagnostique = $this->diagnostiqueConsultationService->createDiagnostique($data);
            return $this->sendSuccessResponse("Diagnostic créé", $diagnostique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateDiagnostique(UpdateDiagnostiqueConsultationRequest $request, $id)
    {
        try {
            $data = $request->validated();
            $diagnostique = $this->diagnostiqueConsultationService->updateDiagnostique($data, $id);
            return $this->sendSuccessResponse("Diagnostic modifié", $diagnostique);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteDiagnostique($id)
    {
        try {
            $this->diagnostiqueConsultationService->deleteDiagnostique($id);
            return $this->sendSuccessResponse("Diagnostic supprimé");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
