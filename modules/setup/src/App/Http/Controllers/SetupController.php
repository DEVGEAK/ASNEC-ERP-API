<?php

namespace Asnec\Setup\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Setup\App\Models\Setup;
use Exception;

class SetupController extends ApiResponse
{
    protected $relations = [
        // Définir les relations à charger
    ];

    public function getAllSetup(): \Illuminate\Http\JsonResponse
    {
        try {
            $items = Setup::with($this->relations)->get();
            return $this->sendSuccessResponse("Liste des setups", $items);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getSetupById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Setup::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Setup trouvé", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function storeSetup(StoreSetupRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Setup::create($request->validated());
            return $this->sendSuccessResponse("Setup créé avec succès", $item, 201);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateSetup(UpdateSetupRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Setup::findOrFail($id);
            $item->update($request->validated());
            return $this->sendSuccessResponse("Setup mis à jour avec succès", $item);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroySetup($id): \Illuminate\Http\JsonResponse
    {
        try {
            $item = Setup::findOrFail($id);
            $item->delete();
            return $this->sendSuccessResponse("Setup supprimé avec succès");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
