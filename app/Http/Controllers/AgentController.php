<?php

namespace App\Http\Controllers;

use App\Services\AgentService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AgentController extends ApiResponse
{
    protected $agentService;

    public function __construct(AgentService $agentService)
    {
        $this->agentService = $agentService;
    }

    public function getAllAgents(): \Illuminate\Http\JsonResponse
    {
        try {
            Log::info("AgentController::getAllAgents - Début");
            $agents = $this->agentService->getAllAgents();
            Log::info("AgentController::getAllAgents - Succès", ['count' => $agents->count()]);
            return $this->sendSuccessResponse("Liste des agents", $agents);
        } catch (Exception $e) {
            Log::error("AgentController::getAllAgents - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    public function getAgent($id): \Illuminate\Http\JsonResponse
    {
        try {
            $agent = $this->agentService->getAgent($id);
            return $this->sendSuccessResponse("Agent trouvé", $agent);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createAgent(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                // Champs Personne
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'sexe' => 'required|in:M,F',
                'date_naissance' => 'required|date',
                'lieu_naissance' => 'nullable|string|max:255',
                'telephone' => 'nullable|string|max:20',
                'email' => 'nullable|email',
                'adresse' => 'nullable|string|max:255',
                'type_piece_identite' => 'nullable|string|max:50',
                'numero_piece_identite' => 'nullable|string|max:50',
                'groupe_sanguin' => 'nullable|string|max:10',
                
                // Champs Agent
                'matricule' => 'nullable|string|max:255|unique:agents,matricule',
                'fonction' => 'nullable|string|max:255',
                'date_embauche' => 'nullable|date',
                'date_fin_embauche' => 'nullable|date|after:date_embauche',
                'email_professionnel' => 'nullable|email',
                'agents_status' => 'nullable|in:Actif,En congé,Retraité',
                'type_contrat' => 'nullable|in:CDI,CDD,Stage,Apprentissage,Interim',
                'horaire_travail' => 'nullable|in:Temps plein,Temps partiel',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $agent = $this->agentService->createAgent($request->all());

            return $this->sendSuccessResponse("Agent créé avec succès", $agent, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateAgent($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                // Champs Personne
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'sexe' => 'required|in:M,F',
                'date_naissance' => 'required|date',
                'lieu_naissance' => 'nullable|string|max:255',
                'telephone' => 'nullable|string|max:20',
                'email' => 'nullable|email',
                'adresse' => 'nullable|string|max:255',
                'type_piece_identite' => 'nullable|string|max:50',
                'numero_piece_identite' => 'nullable|string|max:50',
                'groupe_sanguin' => 'nullable|string|max:10',
                
                // Champs Agent
                'matricule' => 'nullable|string|max:255|unique:agents,matricule,' . $id,
                'fonction' => 'nullable|string|max:255',
                'date_embauche' => 'nullable|date',
                'date_fin_embauche' => 'nullable|date|after:date_embauche',
                'email_professionnel' => 'nullable|email',
                'agents_status' => 'nullable|in:Actif,En congé,Retraité',
                'type_contrat' => 'nullable|in:CDI,CDD,Stage,Apprentissage,Interim',
                'horaire_travail' => 'nullable|in:Temps plein,Temps partiel',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $agent = $this->agentService->updateAgent($request->all(), $id);

            return $this->sendSuccessResponse("Agent mis à jour avec succès", $agent, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteAgent($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->agentService->deleteAgent($id);
            return $this->sendSuccessResponse("Agent supprimé", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

