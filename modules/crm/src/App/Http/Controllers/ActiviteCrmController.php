<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Services\ActiviteCrmService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ActiviteCrmController extends ApiResponse
{
    protected $activiteService;

    public function __construct(ActiviteCrmService $activiteService)
    {
        $this->activiteService = $activiteService;
    }

    public function getAllActivites(): \Illuminate\Http\JsonResponse
    {
        try {
            $activites = $this->activiteService->getAllActivites();
            return $this->sendSuccessResponse("Liste des activités", $activites);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActivite($id): \Illuminate\Http\JsonResponse
    {
        try {
            $activite = $this->activiteService->getActivite($id);
            return $this->sendSuccessResponse("Activité trouvée", $activite);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createActivite(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'type_activites_tiers_id' => 'required|exists:type_activites_tiers,id',
                'titre' => 'required|string|max:255',
                'description' => 'nullable|string',
                'statut' => 'required|in:PLANIFIE,EN_COURS,TERMINE,ANNULE',
                'priorite' => 'required|in:BASSE,NORMALE,HAUTE,URGENTE',
                'date_debut' => 'required|date',
                'date_fin' => 'nullable|date',
                'date_echeance' => 'nullable|date',
                'lieu' => 'nullable|string|max:255',
                'participants' => 'nullable|array',
                'resultats' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            // Vérifier qu'au moins un ID est fourni (tiers, lead ou opportunité)
            $entityIds = array_filter([
                $request->input('tiers_id'),
                $request->input('lead_id'),
                $request->input('opportunite_id')
            ]);

            if (count($entityIds) === 0) {
                return $this->sendErrorResponse("Une activité doit être associée à un tiers, un lead ou une opportunité.", [], 422);
            }

            $activite = $this->activiteService->createActivite($request->all());

            return $this->sendSuccessResponse("Activité créée avec succès", $activite, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateActivite($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'type_activites_tiers_id' => 'required|exists:type_activites_tiers,id',
                'titre' => 'required|string|max:255',
                'description' => 'nullable|string',
                'statut' => 'required|in:PLANIFIE,EN_COURS,TERMINE,ANNULE',
                'priorite' => 'required|in:BASSE,NORMALE,HAUTE,URGENTE',
                'date_debut' => 'required|date',
                'date_fin' => 'nullable|date',
                'date_echeance' => 'nullable|date',
                'lieu' => 'nullable|string|max:255',
                'participants' => 'nullable|array',
                'resultats' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            // Vérifier qu'au moins un ID est fourni
            $entityIds = array_filter([
                $request->input('tiers_id'),
                $request->input('lead_id'),
                $request->input('opportunite_id')
            ]);

            if (count($entityIds) === 0) {
                return $this->sendErrorResponse("Une activité doit être associée à un tiers, un lead ou une opportunité.", [], 422);
            }

            $activite = $this->activiteService->updateActivite($request->all(), $id);

            return $this->sendSuccessResponse("Activité mise à jour avec succès", $activite, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteActivite($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->activiteService->deleteActivite($id);
            return $this->sendSuccessResponse("Activité supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActivitesByTiers($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $activites = $this->activiteService->getActivitesByTiers($tiersId);
            
            // S'assurer que la relation typeActivite est bien chargée et sérialisée
            $activites->loadMissing(['typeActivite']);
            
            // Convertir en array pour garantir la sérialisation des relations
            $activitesArray = $activites->map(function ($activite) {
                $activiteArray = $activite->toArray();
                // S'assurer que typeActivite est bien présent
                if ($activite->typeActivite) {
                    $activiteArray['typeActivite'] = $activite->typeActivite->toArray();
                }
                return $activiteArray;
            });
            
            return $this->sendSuccessResponse("Activités du tiers", $activitesArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActivitesByLead($leadId): \Illuminate\Http\JsonResponse
    {
        try {
            $activites = $this->activiteService->getActivitesByLead($leadId);
            
            // S'assurer que la relation typeActivite est bien chargée et sérialisée
            $activites->loadMissing(['typeActivite']);
            
            // Convertir en array pour garantir la sérialisation des relations
            $activitesArray = $activites->map(function ($activite) {
                $activiteArray = $activite->toArray();
                // S'assurer que typeActivite est bien présent
                if ($activite->typeActivite) {
                    $activiteArray['typeActivite'] = $activite->typeActivite->toArray();
                }
                return $activiteArray;
            });
            
            return $this->sendSuccessResponse("Activités du lead", $activitesArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActivitesByOpportunite($opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            $activites = $this->activiteService->getActivitesByOpportunite($opportuniteId);
            
            // S'assurer que la relation typeActivite est bien chargée et sérialisée
            $activites->loadMissing(['typeActivite']);
            
            // Convertir en array pour garantir la sérialisation des relations
            $activitesArray = $activites->map(function ($activite) {
                $activiteArray = $activite->toArray();
                // S'assurer que typeActivite est bien présent
                if ($activite->typeActivite) {
                    $activiteArray['typeActivite'] = $activite->typeActivite->toArray();
                }
                return $activiteArray;
            });
            
            return $this->sendSuccessResponse("Activités de l'opportunité", $activitesArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // Méthodes pour le contexte des routes REST imbriquées (tiers/{tiersId}/activites)
    public function index($tiersId = null): \Illuminate\Http\JsonResponse
    {
        try {
            if ($tiersId) {
                return $this->getActivitesByTiers($tiersId);
            }
            return $this->getAllActivites();
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(Request $request, $tiersId = null): \Illuminate\Http\JsonResponse
    {
        try {
            // Si un tiersId est fourni dans l'URL, l'ajouter à la requête
            if ($tiersId) {
                $request->merge(['tiers_id' => $tiersId]);
            }

            return $this->createActivite($request);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($tiersId = null, $activiteId = null): \Illuminate\Http\JsonResponse
    {
        try {
            // Si activiteId n'est pas fourni, alors tiersId est en fait l'ID de l'activité
            if ($activiteId === null) {
                $activiteId = $tiersId;
            }
            
            return $this->getActivite($activiteId);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(Request $request, $tiersId = null, $activiteId = null): \Illuminate\Http\JsonResponse
    {
        try {
            // Si activiteId n'est pas fourni, alors tiersId est en fait l'ID de l'activité
            if ($activiteId === null) {
                $activiteId = $tiersId;
                $tiersId = null;
            }
            
            // Si un tiersId est fourni dans l'URL, l'ajouter à la requête
            if ($tiersId) {
                $request->merge(['tiers_id' => $tiersId]);
            }

            return $this->updateActivite($activiteId, $request);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($tiersId = null, $activiteId = null): \Illuminate\Http\JsonResponse
    {
        try {
            // Si activiteId n'est pas fourni, alors tiersId est en fait l'ID de l'activité
            if ($activiteId === null) {
                $activiteId = $tiersId;
            }
            
            return $this->deleteActivite($activiteId);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request, $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            // À implémenter selon vos besoins
            $activites = $this->activiteService->getActivitesByTiers($tiersId);
            return $this->sendSuccessResponse("Résultats de recherche", $activites);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getStatistics($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            // À implémenter selon vos besoins
            return $this->sendSuccessResponse("Statistiques des activités", []);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByStatut($tiersId, $statut): \Illuminate\Http\JsonResponse
    {
        try {
            // À implémenter selon vos besoins
            $activites = $this->activiteService->getActivitesByTiers($tiersId);
            $filtered = $activites->where('statut', strtoupper($statut));
            return $this->sendSuccessResponse("Activités par statut", $filtered->values());
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

