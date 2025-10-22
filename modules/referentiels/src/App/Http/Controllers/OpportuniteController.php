<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Services\OpportuniteService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OpportuniteController extends ApiResponse
{
    use AuthUserTrait;

    protected $opportuniteService;

    public function __construct(OpportuniteService $opportuniteService)
    {
        $this->opportuniteService = $opportuniteService;
    }

    public function getAllOpportunites(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("OpportuniteController::getAllOpportunites - Début");
            $opportunites = $this->opportuniteService->getAllOpportunites();
            Log::info("OpportuniteController::getAllOpportunites - Succès", ['count' => $opportunites->count()]);
            return $this->sendSuccessResponse("Liste des opportunités", $opportunites);
        } catch (Exception $e) {
            Log::error("OpportuniteController::getAllOpportunites - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getOpportunite($id): \Illuminate\Http\JsonResponse
    {
        try {
            $opportunite = $this->opportuniteService->getOpportunite($id);
            return $this->sendSuccessResponse("Opportunité trouvée", $opportunite);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createOpportunite(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'nom' => 'required|string|max:255',
                'lead_id' => 'nullable|exists:leads,id',
                'client_id' => 'nullable|exists:tiers,id',
                'montant_estime' => 'nullable|numeric|min:0',
                'probabilite' => 'nullable|integer|min:0|max:100',
                'date_fermeture_prevue' => 'nullable|date',
                'statut' => 'nullable|in:Ouverte,Gagnée,Perdue,Abandonnée',
                'etape' => 'nullable|in:Prospection,Qualification,Proposition,Négociation,Clôture',
                'produit_service' => 'nullable|string|max:255',
                'source' => 'nullable|string|max:255',
                'commentaire' => 'nullable|string',
                'agent_ids' => 'nullable|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $opportunite = $this->opportuniteService->createOpportunite($request->all());

            return $this->sendSuccessResponse("Opportunité créée avec succès", $opportunite, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateOpportunite($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'nom' => 'required|string|max:255',
                'lead_id' => 'nullable|exists:leads,id',
                'client_id' => 'nullable|exists:tiers,id',
                'montant_estime' => 'nullable|numeric|min:0',
                'probabilite' => 'nullable|integer|min:0|max:100',
                'date_fermeture_prevue' => 'nullable|date',
                'statut' => 'nullable|in:Ouverte,Gagnée,Perdue,Abandonnée',
                'etape' => 'nullable|in:Prospection,Qualification,Proposition,Négociation,Clôture',
                'produit_service' => 'nullable|string|max:255',
                'source' => 'nullable|string|max:255',
                'commentaire' => 'nullable|string',
                'agent_ids' => 'nullable|array',
                'agent_ids.*' => 'exists:agents,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $opportunite = $this->opportuniteService->updateOpportunite($request->all(), $id);

            return $this->sendSuccessResponse("Opportunité mise à jour avec succès", $opportunite, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteOpportunite($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->opportuniteService->deleteOpportunite($id);
            return $this->sendSuccessResponse("Opportunité supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

