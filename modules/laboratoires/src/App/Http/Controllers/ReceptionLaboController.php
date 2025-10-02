<?php

namespace Asnec\Laboratoires\App\Http\Controllers;

use Asnec\Laboratoires\App\Http\Request\StoreReceptionLaboRequest;
use Asnec\Laboratoires\App\Http\Request\UpdateReceptionLaboRequest;
use Asnec\Laboratoires\App\Services\ReceptionLaboService;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;

class ReceptionLaboController extends ApiResponse
{
    protected ReceptionLaboService $receptionLaboService;

    public function __construct(ReceptionLaboService $receptionLaboService)
    {
        $this->receptionLaboService = $receptionLaboService;
    }

    /**
     * Récupérer toutes les réceptions avec leurs prescriptions
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 15);
            $search = $request->get('search');
            $statut = $request->get('statut');
            $dateFrom = $request->get('date_from');
            $dateTo = $request->get('date_to');

            $receptions = $this->receptionLaboService->getAllReceptions(
                $perPage,
                $search,
                $statut,
                $dateFrom,
                $dateTo
            );

            return $this->sendSuccessResponse('Réceptions récupérées avec succès', $receptions);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer une réception spécifique avec ses prescriptions
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $reception = $this->receptionLaboService->getReceptionById($id);

            return $this->sendSuccessResponse('Réception récupérée avec succès', $reception);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rechercher des réceptions avec critères avancés
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $searchData = $request->all();
            $receptions = $this->receptionLaboService->searchReceptions($searchData);

            return $this->sendSuccessResponse('Recherche effectuée avec succès', $receptions);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les réceptions des 30 derniers jours
     *
     * @return JsonResponse
     */
    public function recent(): JsonResponse
    {
        try {
            $receptions = $this->receptionLaboService->showToDaysReceptions();

            return $this->sendSuccessResponse('Réceptions récentes récupérées avec succès', $receptions);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Créer une réception avec prescription d'examens
     *
     * @param StoreReceptionLaboRequest $request
     * @return JsonResponse
     */
    public function store(StoreReceptionLaboRequest $request): JsonResponse
    {
        try {
            $receptionData = $request->validated()['reception'];
            $prescriptionData = $request->validated()['prescription'];
            $examensPrescrits = $request->validated()['examens_prescrits'];

            $reception = $this->receptionLaboService->createReceptionWithPrescription(
                $receptionData,
                $prescriptionData,
                $examensPrescrits
            );

            return $this->sendSuccessResponse('Réception créée avec succès', $reception, 201);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour le statut d'une prescription
     *
     * @param Request $request
     * @param int $prescriptionId
     * @return JsonResponse
     */
    public function updatePrescriptionStatus(Request $request, int $prescriptionId): JsonResponse
    {
        try {
            $request->validate([
                'statut' => 'required|string|in:ENREGISTREE,VALIDEE,EN_ATTENTE_PRELEVEMENT,PRELEVEMENT_EFFECTUE,EN_COURS_ANALYSE,TERMINEE,ANNULEE'
            ]);

            $prescription = $this->receptionLaboService->updatePrescriptionStatus(
                $prescriptionId,
                $request->statut
            );

            return $this->sendSuccessResponse('Statut de la prescription mis à jour avec succès', $prescription);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Mettre à jour le statut d'un examen prescrit
     *
     * @param Request $request
     * @param int $examenPrescritId
     * @return JsonResponse
     */
    public function updateExamenPrescritStatus(Request $request, int $examenPrescritId): JsonResponse
    {
        try {
            $request->validate([
                'statut' => 'required|string|in:DEMANDE,EN_ATTENTE_ANALYSE,ANALYSE_TERMINEE,VALIDE_BIOLOGISTE,ANNULE,REPORTE'
            ]);

            $examenPrescrit = $this->receptionLaboService->updateExamenPrescritStatus(
                $examenPrescritId,
                $request->statut
            );

            return $this->sendSuccessResponse('Statut de l\'examen prescrit mis à jour avec succès', $examenPrescrit);

        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
