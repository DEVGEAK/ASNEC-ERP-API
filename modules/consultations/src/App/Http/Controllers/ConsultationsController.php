<?php

namespace Asnec\Consultations\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Consultations\App\Models\Consultations;
use Exception;

class ConsultationsController extends ApiResponse
{
    protected $relations = [
        // Définir les relations à charger
    ];

    public function getAllConsultations(): \Illuminate\Http\JsonResponse
    {
        try {
            $items = Consultations::with($this->relations)->get();
            return $this->sendSuccessResponse("Liste des consultationss", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getConsultationsById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Consultations::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Consultations trouvé", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function storeConsultations(StoreConsultationsRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Consultations::create($request->validated());
            return $this->sendSuccessResponse("Consultations créé avec succès", $item, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateConsultations(UpdateConsultationsRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Consultations::findOrFail($id);
            $item->update($request->validated());
            return $this->sendSuccessResponse("Consultations mis à jour avec succès", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroyConsultations($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Consultations::findOrFail($id);
            $item->delete();
            return $this->sendSuccessResponse("Consultations supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
