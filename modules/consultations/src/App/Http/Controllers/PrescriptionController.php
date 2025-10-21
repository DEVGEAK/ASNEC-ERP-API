<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Consultations\App\Services\PrescriptionService;
use Exception;

class PrescriptionController extends ApiResponse
{
    protected PrescriptionService $prescriptionService;

    public function __construct(PrescriptionService $prescriptionService)
    {
        $this->prescriptionService = $prescriptionService;
    }

    /**
     * Récupérer toutes les prescriptions d'une consultation
     *
     * @param int $consultationId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllPrescriptions(int $consultationId)
    {
        try {
            $prescriptions = $this->prescriptionService->getAllPrescriptions($consultationId);
            return $this->sendSuccessResponse("Toutes les prescriptions récupérées", $prescriptions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les ordonnances d'une consultation
     *
     * @param int $consultationId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getOrdonnances(int $consultationId)
    {
        try {
            $ordonnances = $this->prescriptionService->getOrdonnances($consultationId);
            return $this->sendSuccessResponse("Ordonnances récupérées", $ordonnances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les prescriptions d'examens d'une consultation
     *
     * @param int $consultationId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPrescriptionExamens(int $consultationId)
    {
        try {
            $prescriptionExamens = $this->prescriptionService->getPrescriptionExamens($consultationId);
            return $this->sendSuccessResponse("Prescriptions d'examens récupérées", $prescriptionExamens);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les prescriptions de soins d'une consultation
     *
     * @param int $consultationId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPrescriptionSoins(int $consultationId)
    {
        try {
            $prescriptionSoins = $this->prescriptionService->getPrescriptionSoins($consultationId);
            return $this->sendSuccessResponse("Prescriptions de soins récupérées", $prescriptionSoins);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
