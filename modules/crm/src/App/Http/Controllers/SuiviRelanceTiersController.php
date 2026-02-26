<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Services\SuiviRelanceTiersService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SuiviRelanceTiersController extends ApiResponse
{
    protected $suiviRelanceService;

    public function __construct(SuiviRelanceTiersService $suiviRelanceService)
    {
        $this->suiviRelanceService = $suiviRelanceService;
    }

    /**
     * Relances du jour (filtrées par date_prevue, tous statuts).
     */
    public function getRelancesDuJour(string $date): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->getRelancesDuJour($date);
            $relancesArray = $relances->map(function ($relance) {
                $arr = $relance->toArray();
                if ($relance->objetRelance) {
                    $arr['objet_relance'] = $relance->objetRelance->toArray();
                }
                $arr['date_prevue'] = $relance->date_prevue ? $relance->date_prevue->format('Y-m-d H:i:s') : null;
                $arr['date_realisee'] = $relance->date_realisee ? $relance->date_realisee->format('Y-m-d H:i:s') : null;
                return $arr;
            });
            return $this->sendSuccessResponse('Relances du jour', $relancesArray->values()->all());
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllSuiviRelances(): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->getAllSuiviRelances();
            return $this->sendSuccessResponse("Liste des relances", $relances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getSuiviRelance($id): \Illuminate\Http\JsonResponse
    {
        try {
            $relance = $this->suiviRelanceService->getSuiviRelance($id);
            return $this->sendSuccessResponse("Relance trouvée", $relance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createSuiviRelance(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'objet_relance_id' => 'required|exists:objet_relances,id',
                'priorite' => 'required|in:BASSE,NORMALE,HAUTE,URGENTE',
                'statut' => 'required|in:PLANIFIE,REALISE,REPORTE,ANNULE',
                'date_prevue' => 'required|date',
                'date_realisee' => 'nullable|date',
                'prochaine_relance' => 'nullable|date',
                'canal_communication' => 'required|in:TEL,EMAIL,SMS,COURRIER,VISITE',
                'contenu_echange' => 'nullable|string',
                'resultat_obtenu' => 'nullable|string',
                'actions_suivre' => 'nullable|string',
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
                return $this->sendErrorResponse("Une relance doit être associée à un tiers, un lead ou une opportunité.", [], 422);
            }

            $relance = $this->suiviRelanceService->createSuiviRelance($request->all());

            return $this->sendSuccessResponse("Relance créée avec succès", $relance, 201);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function updateSuiviRelance($id, Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'objet_relance_id' => 'required|exists:objet_relances,id',
                'priorite' => 'required|in:BASSE,NORMALE,HAUTE,URGENTE',
                'statut' => 'required|in:PLANIFIE,REALISE,REPORTE,ANNULE',
                'date_prevue' => 'required|date',
                'date_realisee' => 'nullable|date',
                'prochaine_relance' => 'nullable|date',
                'canal_communication' => 'required|in:TEL,EMAIL,SMS,COURRIER,VISITE',
                'contenu_echange' => 'nullable|string',
                'resultat_obtenu' => 'nullable|string',
                'actions_suivre' => 'nullable|string',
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
                return $this->sendErrorResponse("Une relance doit être associée à un tiers, un lead ou une opportunité.", [], 422);
            }

            $relance = $this->suiviRelanceService->updateSuiviRelance($request->all(), $id);

            return $this->sendSuccessResponse("Relance mise à jour avec succès", $relance, 200);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteSuiviRelance($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->suiviRelanceService->deleteSuiviRelance($id);
            return $this->sendSuccessResponse("Relance supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getRelancesByTiers($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->getRelancesByTiers($tiersId);
            
            // S'assurer que la relation objetRelance est bien chargée et sérialisée
            $relances->loadMissing(['objetRelance']);
            
            // Convertir en array pour garantir la sérialisation des relations
            $relancesArray = $relances->map(function ($relance) {
                $relanceArray = $relance->toArray();
                // S'assurer que objetRelance est bien présent
                if ($relance->objetRelance) {
                    $relanceArray['objetRelance'] = $relance->objetRelance->toArray();
                }
                // Formater les dates datetime au format Y-m-d H:i:s pour éviter la conversion UTC
                if (isset($relanceArray['date_prevue'])) {
                    $relanceArray['date_prevue'] = $relance->date_prevue ? $relance->date_prevue->format('Y-m-d H:i:s') : null;
                }
                if (isset($relanceArray['date_realisee'])) {
                    $relanceArray['date_realisee'] = $relance->date_realisee ? $relance->date_realisee->format('Y-m-d H:i:s') : null;
                }
                if (isset($relanceArray['prochaine_relance'])) {
                    $relanceArray['prochaine_relance'] = $relance->prochaine_relance ? $relance->prochaine_relance->format('Y-m-d H:i:s') : null;
                }
                return $relanceArray;
            });
            
            return $this->sendSuccessResponse("Relances du tiers", $relancesArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getRelancesByLead($leadId): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->getRelancesByLead($leadId);
            
            // S'assurer que la relation objetRelance est bien chargée et sérialisée
            $relances->loadMissing(['objetRelance']);
            
            // Convertir en array pour garantir la sérialisation des relations
            $relancesArray = $relances->map(function ($relance) {
                $relanceArray = $relance->toArray();
                // S'assurer que objetRelance est bien présent
                if ($relance->objetRelance) {
                    $relanceArray['objetRelance'] = $relance->objetRelance->toArray();
                }
                // Formater les dates datetime au format Y-m-d H:i:s pour éviter la conversion UTC
                if (isset($relanceArray['date_prevue'])) {
                    $relanceArray['date_prevue'] = $relance->date_prevue ? $relance->date_prevue->format('Y-m-d H:i:s') : null;
                }
                if (isset($relanceArray['date_realisee'])) {
                    $relanceArray['date_realisee'] = $relance->date_realisee ? $relance->date_realisee->format('Y-m-d H:i:s') : null;
                }
                if (isset($relanceArray['prochaine_relance'])) {
                    $relanceArray['prochaine_relance'] = $relance->prochaine_relance ? $relance->prochaine_relance->format('Y-m-d H:i:s') : null;
                }
                return $relanceArray;
            });
            
            return $this->sendSuccessResponse("Relances du lead", $relancesArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getRelancesByOpportunite($opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->getRelancesByOpportunite($opportuniteId);
            
            // S'assurer que la relation objetRelance est bien chargée et sérialisée
            $relances->loadMissing(['objetRelance']);
            
            // Convertir en array pour garantir la sérialisation des relations
            $relancesArray = $relances->map(function ($relance) {
                $relanceArray = $relance->toArray();
                // S'assurer que objetRelance est bien présent
                if ($relance->objetRelance) {
                    $relanceArray['objetRelance'] = $relance->objetRelance->toArray();
                }
                // Formater les dates datetime au format Y-m-d H:i:s pour éviter la conversion UTC
                if (isset($relanceArray['date_prevue'])) {
                    $relanceArray['date_prevue'] = $relance->date_prevue ? $relance->date_prevue->format('Y-m-d H:i:s') : null;
                }
                if (isset($relanceArray['date_realisee'])) {
                    $relanceArray['date_realisee'] = $relance->date_realisee ? $relance->date_realisee->format('Y-m-d H:i:s') : null;
                }
                if (isset($relanceArray['prochaine_relance'])) {
                    $relanceArray['prochaine_relance'] = $relance->prochaine_relance ? $relance->prochaine_relance->format('Y-m-d H:i:s') : null;
                }
                return $relanceArray;
            });
            
            return $this->sendSuccessResponse("Relances de l'opportunité", $relancesArray);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    // Méthodes pour le contexte des routes REST imbriquées (tiers/{tiersId}/relances)
    public function index($tiersId = null): \Illuminate\Http\JsonResponse
    {
        try {
            if ($tiersId) {
                return $this->getRelancesByTiers($tiersId);
            }
            return $this->getAllSuiviRelances();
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

            return $this->createSuiviRelance($request);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            return $this->getSuiviRelance($suiviId);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(Request $request, $tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            // Si un tiersId est fourni dans l'URL, l'ajouter à la requête
            if ($tiersId) {
                $request->merge(['tiers_id' => $tiersId]);
            }

            return $this->updateSuiviRelance($suiviId, $request);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            return $this->deleteSuiviRelance($suiviId);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function search(Request $request, $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->searchRelancesByTiers($tiersId, $request->all());
            return $this->sendSuccessResponse("Résultats de recherche", $relances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getStatistics($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = $this->suiviRelanceService->getStatisticsByTiers($tiersId);
            return $this->sendSuccessResponse("Statistiques des relances", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByStatut($tiersId, $statut): \Illuminate\Http\JsonResponse
    {
        try {
            $relances = $this->suiviRelanceService->getRelancesByTiersAndStatut($tiersId, $statut);
            return $this->sendSuccessResponse("Relances par statut", $relances);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function marquerRealise(Request $request, $tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'date_realisee' => 'required|date',
                'contenu_echange' => 'nullable|string',
                'resultat_obtenu' => 'nullable|string',
                'actions_suivre' => 'nullable|string',
                'prochaine_relance' => 'nullable|date',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $data = array_merge($request->all(), ['statut' => 'REALISE']);
            $relance = $this->suiviRelanceService->updateSuiviRelance($data, $suiviId);

            return $this->sendSuccessResponse("Relance marquée comme réalisée", $relance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function reporter(Request $request, $tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'date_prevue' => 'required|date',
                'motif_report' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Données de validation échouées", $validator->errors(), 422);
            }

            $data = array_merge($request->all(), ['statut' => 'REPORTE']);
            $relance = $this->suiviRelanceService->updateSuiviRelance($data, $suiviId);

            return $this->sendSuccessResponse("Relance reportée", $relance);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

