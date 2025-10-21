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

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $consultations = $this->consultationService->getAllConsultations();
            return $this->sendSuccessResponse("Liste des consultations du jour", $consultations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreConsultationRequest $request)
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

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $consultation = $this->consultationService->getConsultationById($id);
            return $this->sendSuccessResponse("Consultation trouvée", $consultation);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateConsultationRequest $request, $id)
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $this->consultationService->deleteConsultation($id);
            return $this->sendSuccessResponse("Consultation supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // Méthodes supplémentaires pour compatibilité
    public function getAllConsultations()
    {
        return $this->index();
    }

    public function getConsultationById($id): \Illuminate\Http\JsonResponse
    {
        return $this->show($id);
    }

    public function createConsultation(StoreConsultationRequest $request)
    {
        return $this->store($request);
    }

    public function updateConsultation(UpdateConsultationRequest $request, $id)
    {
        return $this->update($request, $id);
    }

    public function deleteConsultation($id)
    {
        return $this->destroy($id);
    }
}
