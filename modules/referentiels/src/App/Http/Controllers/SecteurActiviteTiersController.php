<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\SecteurActiviteTiersService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SecteurActiviteTiersController extends ApiResponse
{
    use AuthUserTrait;

    protected $secteurActiviteTiersService;

    public function __construct(SecteurActiviteTiersService $secteurActiviteTiersService)
    {
        $this->secteurActiviteTiersService = $secteurActiviteTiersService;
    }

    public function getAllSecteurActiviteTiers(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("SecteurActiviteTiersController::getAllSecteurActiviteTiers - Début");
            $secteurActiviteTiers = $this->secteurActiviteTiersService->getAllSecteurActiviteTiers();
            Log::info("SecteurActiviteTiersController::getAllSecteurActiviteTiers - Succès", ['count' => $secteurActiviteTiers->count()]);
            return $this->sendSuccessResponse("Liste des secteurs d'activités tiers", $secteurActiviteTiers);
        } catch (Exception $e) {
            Log::error("SecteurActiviteTiersController::getAllSecteurActiviteTiers - Erreur", ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getSecteurActiviteTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $secteurActiviteTiers = $this->secteurActiviteTiersService->getSecteurActiviteTiers($id);
            return $this->sendSuccessResponse("Secteur d'activité tiers trouvé", $secteurActiviteTiers);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createSecteurActiviteTiers(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:secteur_activites_tiers,name',
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $secteurActiviteTiers = $this->secteurActiviteTiersService->createSecteurActiviteTiers($request->all());

            return $this->sendSuccessResponse("Secteur d'activité tiers créé avec succès", $secteurActiviteTiers, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateSecteurActiviteTiers($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255|unique:secteur_activites_tiers,name,' . $id,
                'description' => 'nullable|string',
                'status' => 'boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $secteurActiviteTiers = $this->secteurActiviteTiersService->updateSecteurActiviteTiers($request->all(), $id);

            return $this->sendSuccessResponse(
                "Secteur d'activité tiers mis à jour avec succès",
                $secteurActiviteTiers,
                200
            );
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteSecteurActiviteTiers($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->secteurActiviteTiersService->deleteSecteurActiviteTiers($id);
            return $this->sendSuccessResponse("Secteur d'activité tiers supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

