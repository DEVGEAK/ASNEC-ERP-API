<?php

namespace Asnec\Agenda\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Agenda\App\Interfaces\IEvenementAgendaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EvenementAgendaController extends ApiResponse
{
    protected $evenementService;

    public function __construct(IEvenementAgendaService $evenementService)
    {
        $this->evenementService = $evenementService;
    }

    /**
     * Liste tous les événements
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['type', 'statut', 'priorite', 'user_id', 'module_source', 'date_debut', 'date_fin']);
            $evenements = $this->evenementService->getAllEvenements($filters);

            return $this->sendSuccessResponse(
                "Liste des événements récupérée",
                $evenements,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Afficher un événement
     */
    public function show($id): JsonResponse
    {
        try {
            $evenement = $this->evenementService->getEvenementById($id);
            return $this->sendSuccessResponse("Détails de l'événement", $evenement, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer un événement
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'titre' => 'required|string|max:255',
                'description' => 'nullable|string',
                'date_debut' => 'required|date',
                'date_fin' => 'nullable|date|after:date_debut',
                'type' => 'required|string',
                'statut' => 'nullable|in:planifie,en_cours,termine,annule,reporte',
                'priorite' => 'nullable|in:basse,normale,haute,urgente',
                'module_source' => 'required|string',
                'user_id' => 'required|exists:users,id',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Validation échouée", $validator->errors(), 422);
            }

            $evenement = $this->evenementService->createEvenement($request->all());

            return $this->sendSuccessResponse("Événement créé avec succès", $evenement, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un événement
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'titre' => 'sometimes|required|string|max:255',
                'description' => 'nullable|string',
                'date_debut' => 'sometimes|required|date',
                'date_fin' => 'nullable|date',
                'statut' => 'nullable|in:planifie,en_cours,termine,annule,reporte',
                'priorite' => 'nullable|in:basse,normale,haute,urgente',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Validation échouée", $validator->errors(), 422);
            }

            $evenement = $this->evenementService->updateEvenement($id, $request->all());

            return $this->sendSuccessResponse("Événement mis à jour", $evenement, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un événement
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->evenementService->deleteEvenement($id);
            return $this->sendSuccessResponse("Événement supprimé", ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Événements du mois
     */
    public function getByMonth($year, $month): JsonResponse
    {
        try {
            $evenements = $this->evenementService->getEvenementsByMonth($year, $month);
            return $this->sendSuccessResponse("Événements de $month/$year", $evenements, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Événements de la semaine
     */
    public function getByWeek($date): JsonResponse
    {
        try {
            $evenements = $this->evenementService->getEvenementsByWeek($date);
            return $this->sendSuccessResponse("Événements de la semaine", $evenements, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Événements du jour
     */
    public function getByDay($date): JsonResponse
    {
        try {
            $evenements = $this->evenementService->getEvenementsByDay($date);
            return $this->sendSuccessResponse("Événements du jour", $evenements, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Déplacer un événement
     */
    public function move(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'date_debut' => 'required|date',
                'date_fin' => 'nullable|date',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Validation échouée", $validator->errors(), 422);
            }

            $evenement = $this->evenementService->moveEvenement($id, $request->all());

            return $this->sendSuccessResponse("Événement déplacé", $evenement, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Statistiques
     */
    public function getStats(): JsonResponse
    {
        try {
            $stats = $this->evenementService->getStatistiques();
            return $this->sendSuccessResponse("Statistiques de l'agenda", $stats, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

