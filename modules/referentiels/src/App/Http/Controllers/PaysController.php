<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\PaysService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PaysController extends ApiResponse
{
    use AuthUserTrait;

    protected $paysService;

    public function __construct(PaysService $paysService)
    {
        $this->paysService = $paysService;
    }

    public function getAllPays(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("PaysController::getAllPays - Début");
            $pays = $this->paysService->getAllPays();
            Log::info("PaysController::getAllPays - Succès", ['count' => $pays->count()]);
            return $this->sendSuccessResponse("Liste des pays", $pays);
        } catch (Exception $e) {
            Log::error("PaysController::getAllPays - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getPays($id): \Illuminate\Http\JsonResponse
    {
        try {
            $pays = $this->paysService->getPays($id);
            return $this->sendSuccessResponse("Pays trouvé", $pays);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createPays(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:pays,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $pays = $this->paysService->createPays($request->all());

            return $this->sendSuccessResponse("Pays créé avec succès", $pays, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updatePays($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:pays,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $pays = $this->paysService->updatePays($request->all(), $id);

            return $this->sendSuccessResponse(
                "Pays mis à jour avec succès",
                $pays,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deletePays($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->paysService->deletePays($id);
            return $this->sendSuccessResponse("Pays supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

