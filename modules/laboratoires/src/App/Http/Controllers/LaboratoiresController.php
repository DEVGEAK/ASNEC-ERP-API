<?php

namespace Asnec\Laboratoires\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Laboratoires\App\Models\Laboratoires;
use Exception;

class LaboratoiresController extends ApiResponse
{
    protected $relations = [
        // Définir les relations à charger
    ];

    public function getAllLaboratoires(): \Illuminate\Http\JsonResponse
    {
        try {
            $items = Laboratoires::with($this->relations)->get();
            return $this->sendSuccessResponse("Liste des laboratoiress", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getLaboratoiresById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Laboratoires::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Laboratoires trouvé", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function storeLaboratoires(StoreLaboratoiresRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Laboratoires::create($request->validated());
            return $this->sendSuccessResponse("Laboratoires créé avec succès", $item, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateLaboratoires(UpdateLaboratoiresRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Laboratoires::findOrFail($id);
            $item->update($request->validated());
            return $this->sendSuccessResponse("Laboratoires mis à jour avec succès", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroyLaboratoires($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Laboratoires::findOrFail($id);
            $item->delete();
            return $this->sendSuccessResponse("Laboratoires supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
