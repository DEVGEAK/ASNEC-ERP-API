<?php

namespace Asnec\Raa\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Raa\App\Http\Request\StoreRendezVousRequest;
use Asnec\Raa\App\Http\Request\UpdateRendezVousRequest;
use Asnec\Raa\App\Models\RendezVous;
use Asnec\Raa\App\Services\RendezVousService;
use Exception;
use Illuminate\Http\Request;

class RendezVousController extends ApiResponse
{
    protected RendezVousService $rendezVousService;

    public function __construct(RendezVousService $rendezVousService)
    {
        $this->rendezVousService = $rendezVousService;
    }
    public function getAllRendezVous(): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = $this->rendezVousService->getAllRendezVous();
            return $this->sendSuccessResponse("Liste des rendez-vous", $rendezVous);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function showToDaysRendezVous(): \Illuminate\Http\JsonResponse
    {
        try {
            $receptions = $this->rendezVousService->showToDaysRendezvous();
            return $this->sendSuccessResponse('Liste des rendez-vous promgrammé du jour du jour.', $receptions);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Liste des rendez-vous du jour pour le département de l'utilisateur connecté
     */
    public function showToDaysRendezVousByDepartment(): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = $this->rendezVousService->showToDaysRendezVousByDepartment();
            return $this->sendSuccessResponse('Liste des rendez-vous du jour pour le département.', $rendezVous);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function searchRendezVous(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = $this->rendezVousService->searchRendezVous($request->all());
            return $this->sendSuccessResponse("Résultats de la recherche", $rendezVous->load(
                'patient.personne',
                'agent.personne',
                'department',
                'created_by',
                'updated_by'
            ));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getRendezVousById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = $this->rendezVousService->getAllRendezVous($id);
            return $this->sendSuccessResponse("Rendez-vous trouvé", $rendezVous);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function createRendezVous(StoreRendezVousRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = $this->rendezVousService->createRendezVous($request->all());
            return $this->sendSuccessResponse("Rendez-vous créé", $rendezVous);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateRendezVous(UpdateRendezVousRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = $this->rendezVousService->updateRendezVous($request->all(), $id);
            return $this->sendSuccessResponse("Rendez-vous modifié", $rendezVous);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function deleteRendezVous($id): \Illuminate\Http\JsonResponse
    {
        try {
            $rendezVous = RendezVous::findOrFail($id);
            $rendezVous->delete();
            return $this->sendSuccessResponse("Rendez-vous supprimé", null);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Traite un rendez-vous (remplit contenu_traite, traited_by, statut)
     */
    public function traiterRendezVous(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                'contenu_traite' => 'required|string',
                'statut' => 'required|in:Effectué,Annulé',
            ]);
            $rendezVous = $this->rendezVousService->traiterRendezVous($id, $validated['contenu_traite'], $validated['statut']);
            return $this->sendSuccessResponse("Rendez-vous traité", $rendezVous);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupère les créneaux libres pour un agent à une date donnée
     */
    public function getCreneauxLibres($agentId, $date, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $dureeMinutes = $request->get('duree', 30);
            $heureOuverture = $request->get('heure_ouverture', '08:00');
            $heureFermeture = $request->get('heure_fermeture', '17:00');
            
            $creneauxLibres = $this->rendezVousService->suggererCreneauxLibres(
                $agentId, 
                $date, 
                $dureeMinutes, 
                $heureOuverture, 
                $heureFermeture
            );
            
            return $this->sendSuccessResponse("Créneaux libres trouvés", $creneauxLibres);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Vérifie la disponibilité d'un créneau
     */
    public function verifierCreneauDisponible(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                'agent_id' => 'required|integer|exists:agents,id',
                'date_programme' => 'required|date',
                'heure_debut' => 'required|date_format:H:i',
                'heure_fin' => 'required|date_format:H:i|after:heure_debut',
                'rendez_vous_id' => 'nullable|integer|exists:rendez_vous,id'
            ]);

            $disponible = $this->rendezVousService->creneauDisponible(
                $validated['agent_id'],
                $validated['date_programme'],
                $validated['heure_debut'],
                $validated['heure_fin'],
                $validated['rendez_vous_id'] ?? null
            );

            return $this->sendSuccessResponse("Vérification du créneau", [
                'disponible' => $disponible,
                'message' => $disponible ? 'Créneau disponible' : 'Créneau non disponible - conflit détecté'
            ]);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupère les créneaux occupés pour un agent à une date donnée
     */
    public function getCreneauxOccupes($agentId, $date): \Illuminate\Http\JsonResponse
    {
        try {
            $creneauxOccupes = $this->rendezVousService->getCreneauxOccupes($agentId, $date);
            return $this->sendSuccessResponse("Créneaux occupés", $creneauxOccupes);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Filtre les rendez-vous selon les critères fournis
     */
    public function filterRendezVous(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->all();
            $rendezVous = $this->rendezVousService->filterRendezVous($filters);
            return $this->sendSuccessResponse("Rendez-vous filtrés", $rendezVous);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

}
