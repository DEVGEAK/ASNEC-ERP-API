<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreReceptionRequest;
use Asnec\Raa\App\Http\Request\UpdateReceptionRequest;
use Asnec\Raa\App\Services\ReceptionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceptionController extends ApiResponse
{
    protected ReceptionService $receptionService;

    public function __construct(ReceptionService $receptionService)
    {
        $this->receptionService = $receptionService;
    }


    public function getAllReceptionsService(): JsonResponse
    {
        try {
            $receptions = $this->receptionService->getAllReceptionsServices();

            return $this->sendSuccessResponse('Liste des réceptions du service.', $receptions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllReceptions(): JsonResponse
    {
        try {
            $receptions = $this->receptionService->getAllReceptions();

            return $this->sendSuccessResponse('Liste des réceptions.', $receptions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getReceptiontById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $data = $this->receptionService->getAllReceptions($id);
            if (!$data) {
                return $this->sendSuccessResponse("Reception non trouvée", null, 404);
            }
            return $this->sendSuccessResponse("Reception trouvée", $data);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function showToDaysReceptions(): JsonResponse
    {
        try {
            $receptions = $this->receptionService->showToDaysReceptions();

            return $this->sendSuccessResponse('Liste des réceptions du jour.', $receptions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
    public function searchReceptions(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $critere = $request->only([
                'nom', 'prenom', 'nip', 'telephone',
                'numero_piece_identite', 'numero_ticket', 'nep',
                'date_naissance', 'sexe',
                'date_debut', 'date_fin'
            ]);
            $receptions = $this->receptionService->searchReceptions($critere);
            return $this->sendSuccessResponse("Résultats de la recherche", $receptions);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
    public function createReception(StoreReceptionRequest $request): JsonResponse
    {
        try {
            $validatedData = $request->validated();

            $result = $this->receptionService->createReception(
                $validatedData['reception'],
                $validatedData['prestations'],
                $validatedData['admission'],
            );

            return $this->sendSuccessResponse('Réception créée avec succès.', $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }

    public function updateReception(UpdateReceptionRequest $request, $id): JsonResponse
    {
        try {
            $validatedData = $request->validated();

            $result = $this->receptionService->updateReception(
                $id,
                $validatedData['reception'] ?? [],
                $validatedData['prestations'] ?? [],
                $validatedData['admission'] ?? [],
            );

            return $this->sendSuccessResponse('Réception mise à jour avec succès.', $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }

    public function archiveReception(Request $request, $id): JsonResponse
    {
        try {
            $raison = $request->input('raison_archivage');
            $reception = $this->receptionService->archiveReception($id, $raison);
            return $this->sendSuccessResponse('Réception archivée avec succès.', $reception);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }
}
