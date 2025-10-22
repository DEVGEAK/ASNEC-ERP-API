<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Models\Crm;
use Exception;

class CrmController extends ApiResponse
{
    protected $relations = [
        // Définir les relations à charger
    ];

    public function getAllCrm(): \Illuminate\Http\JsonResponse
    {
        try {
            $items = Crm::with($this->relations)->get();
            return $this->sendSuccessResponse("Liste des crms", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCrmById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Crm::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Crm trouvé", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function storeCrm(StoreCrmRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Crm::create($request->validated());
            return $this->sendSuccessResponse("Crm créé avec succès", $item, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCrm(UpdateCrmRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Crm::findOrFail($id);
            $item->update($request->validated());
            return $this->sendSuccessResponse("Crm mis à jour avec succès", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroyCrm($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Crm::findOrFail($id);
            $item->delete();
            return $this->sendSuccessResponse("Crm supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
