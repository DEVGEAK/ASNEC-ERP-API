<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\VilleService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class VilleController extends ApiResponse
{
    use AuthUserTrait;

    protected $villeService;

    public function __construct(VilleService $villeService)
    {
        $this->villeService = $villeService;
    }

    public function getAllVilles(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("VilleController::getAllVilles - Début");
            $villes = $this->villeService->getAllVilles();
            Log::info("VilleController::getAllVilles - Succès", ['count' => $villes->count()]);
            return $this->sendSuccessResponse("Liste des villes", $villes);
        } catch (Exception $e) {
            Log::error("VilleController::getAllVilles - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getVille($id): \Illuminate\Http\JsonResponse
    {
        try {
            $ville = $this->villeService->getVille($id);
            return $this->sendSuccessResponse("Ville trouvée", $ville);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createVille(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'pays_id' => 'required|exists:pays,id',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $ville = $this->villeService->createVille($request->all());

            return $this->sendSuccessResponse("Ville créée avec succès", $ville, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateVille($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'pays_id' => 'required|exists:pays,id',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $ville = $this->villeService->updateVille($request->all(), $id);

            return $this->sendSuccessResponse(
                "Ville mise à jour avec succès",
                $ville,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteVille($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->villeService->deleteVille($id);
            return $this->sendSuccessResponse("Ville supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getVillesByPays($paysId): \Illuminate\Http\JsonResponse
    {
        try {
            $villes = $this->villeService->getVillesByPays($paysId);
            return $this->sendSuccessResponse("Villes du pays", $villes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

