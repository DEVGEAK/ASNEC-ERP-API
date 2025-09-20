<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Consultations\App\Http\Request\StoreConsultationRequest;
use Asnec\Consultations\App\Http\Request\UpdateConsultationRequest;
use Asnec\Consultations\App\Services\ConsultationService;
use Exception;

class ConsultationController extends ApiResponse
{
    protected ConsultationService $consultationService;

    public function __construct(ConsultationService $consultationService)
    {
        $this->consultationService = $consultationService;
    }

    public function getAllConsultations()
    {
        try {
            $consultations = $this->consultationService->getAllConsultations();
            return $this->sendSuccessResponse("Liste des consultations du jour", $consultations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getConsultationById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $consultation = $this->consultationService->getConsultationById($id);
            return $this->sendSuccessResponse("Consultation trouvée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createConsultation(StoreConsultationRequest $request)
    {
        try {
            $data = $request->validated();
            if ($request->hasFile('files')) {
                $data['files'] = $request->file('files');
            }
            $consultation = $this->consultationService->createConsultation($data);
            return $this->sendSuccessResponse("Consultation créée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateConsultation(UpdateConsultationRequest $request, $id)
    {
        try {
            $data = $request->validated();
            if ($request->hasFile('files')) {
                $data['files'] = $request->file('files');
            }
            if ($request->has('delete_old_files')) {
                $data['delete_old_files'] = $request->boolean('delete_old_files');
            }
            $consultation = $this->consultationService->updateConsultation($data, $id);
            return $this->sendSuccessResponse("Consultation modifiée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteConsultation($id)
    {
        try {
            $this->consultationService->deleteConsultation($id);
            return $this->sendSuccessResponse("Consultation supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
