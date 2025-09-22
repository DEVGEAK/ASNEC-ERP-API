<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\SuiviRelanceTiers;
use Asnec\Referentiels\App\Models\Tiers;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SuiviRelanceTiersController extends ApiResponse
{
    /**
     * Charger les relations de manière sécurisée
     */
    private function loadSuiviRelanceRelations(SuiviRelanceTiers $suivi): void
    {
        $suivi->load(['tiers', 'objetRelance']);

        /*if (!is_null($suivi->getAttribute('created_by'))) {
            $suivi->load(['created_by']);
        }

        if (!is_null($suivi->getAttribute('updated_by'))) {
            $suivi->load(['updated_by']);
        }*/
    }

    /**
     * Récupérer tous les suivis de relance d'un tiers
     */
    public function index($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $suivis = SuiviRelanceTiers::with(['objetRelance', 'created_by', 'updated_by'])
                                    ->byTiers($tiersId)
                                    ->orderBy('date_prevue', 'desc')
                                    ->get();

            return $this->sendSuccessResponse("Suivis de relance du tiers", $suivis);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Récupérer un suivi de relance spécifique
     */
    public function show($tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $suivi = SuiviRelanceTiers::byTiers($tiersId)->findOrFail($suiviId);
            $this->loadSuiviRelanceRelations($suivi);

            return $this->sendSuccessResponse("Suivi de relance trouvé", $suivi);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Créer un nouveau suivi de relance
     */
    public function store(Request $request, $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            // Vérifier que le tiers existe
            $tiers = Tiers::findOrFail($tiersId);

            // Validation
            $validatedData = $request->validate([
                'objet_relance_id' => 'required|exists:objet_relances,id',
                'priorite' => 'required|in:BASSE,NORMALE,HAUTE,URGENTE',
                'statut' => 'nullable|in:PLANIFIE,REALISE,REPORTE,ANNULE',
                'date_prevue' => 'required|date',
                'date_realisee' => 'nullable|date',
                'prochaine_relance' => 'nullable|date|after:date_prevue',
                'canal_communication' => 'required|in:TEL,EMAIL,SMS,COURRIER,VISITE',
                'contenu_echange' => 'nullable|string',
                'resultat_obtenu' => 'nullable|string',
                'actions_suivre' => 'nullable|string'
            ]);

            $suivi = SuiviRelanceTiers::create([
                'tiers_id' => $tiersId,
                'objet_relance_id' => $validatedData['objet_relance_id'],
                'priorite' => $validatedData['priorite'],
                'statut' => $validatedData['statut'] ?? 'PLANIFIE',
                'date_prevue' => $validatedData['date_prevue'],
                'date_realisee' => $validatedData['date_realisee'] ?? null,
                'prochaine_relance' => $validatedData['prochaine_relance'] ?? null,
                'canal_communication' => $validatedData['canal_communication'],
                'contenu_echange' => $validatedData['contenu_echange'] ?? null,
                'resultat_obtenu' => $validatedData['resultat_obtenu'] ?? null,
                'actions_suivre' => $validatedData['actions_suivre'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->loadSuiviRelanceRelations($suivi);

            return $this->sendSuccessResponse("Suivi de relance créé avec succès", $suivi);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Mettre à jour un suivi de relance
     */
    public function update(Request $request, $tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $suivi = SuiviRelanceTiers::byTiers($tiersId)->findOrFail($suiviId);

            // Validation
            $validatedData = $request->validate([
                'objet_relance_id' => 'required|exists:objet_relances,id',
                'priorite' => 'required|in:BASSE,NORMALE,HAUTE,URGENTE',
                'statut' => 'required|in:PLANIFIE,REALISE,REPORTE,ANNULE',
                'date_prevue' => 'required|date',
                'date_realisee' => 'nullable|date',
                'prochaine_relance' => 'nullable|date|after:date_prevue',
                'canal_communication' => 'required|in:TEL,EMAIL,SMS,COURRIER,VISITE',
                'contenu_echange' => 'nullable|string',
                'resultat_obtenu' => 'nullable|string',
                'actions_suivre' => 'nullable|string'
            ]);

            $suivi->update([
                'objet_relance_id' => $validatedData['objet_relance_id'],
                'priorite' => $validatedData['priorite'],
                'statut' => $validatedData['statut'],
                'date_prevue' => $validatedData['date_prevue'],
                'date_realisee' => $validatedData['date_realisee'] ?? null,
                'prochaine_relance' => $validatedData['prochaine_relance'] ?? null,
                'canal_communication' => $validatedData['canal_communication'],
                'contenu_echange' => $validatedData['contenu_echange'] ?? null,
                'resultat_obtenu' => $validatedData['resultat_obtenu'] ?? null,
                'actions_suivre' => $validatedData['actions_suivre'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            $this->loadSuiviRelanceRelations($suivi);

            return $this->sendSuccessResponse("Suivi de relance mis à jour avec succès", $suivi);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Supprimer un suivi de relance
     */
    public function destroy($tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $suivi = SuiviRelanceTiers::byTiers($tiersId)->findOrFail($suiviId);
            $suivi->delete();

            return $this->sendSuccessResponse("Suivi de relance supprimé avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Marquer une relance comme réalisée
     */
    public function marquerRealise(Request $request, $tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $suivi = SuiviRelanceTiers::byTiers($tiersId)->findOrFail($suiviId);

            $validatedData = $request->validate([
                'date_realisee' => 'nullable|date',
                'resultat_obtenu' => 'nullable|string',
                'actions_suivre' => 'nullable|string',
                'prochaine_relance' => 'nullable|date|after:today'
            ]);

            $suivi->update([
                'statut' => 'REALISE',
                'date_realisee' => $validatedData['date_realisee'] ?? now()->toDateString(),
                'resultat_obtenu' => $validatedData['resultat_obtenu'] ?? $suivi->resultat_obtenu,
                'actions_suivre' => $validatedData['actions_suivre'] ?? $suivi->actions_suivre,
                'prochaine_relance' => $validatedData['prochaine_relance'] ?? $suivi->prochaine_relance,
                'updated_by' => auth()->id(),
            ]);

            $this->loadSuiviRelanceRelations($suivi);

            return $this->sendSuccessResponse("Relance marquée comme réalisée", $suivi);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Reporter une relance
     */
    public function reporter(Request $request, $tiersId, $suiviId): \Illuminate\Http\JsonResponse
    {
        try {
            $suivi = SuiviRelanceTiers::byTiers($tiersId)->findOrFail($suiviId);

            $validatedData = $request->validate([
                'nouvelle_date' => 'required|date|after:today',
                'motif_report' => 'nullable|string'
            ]);

            $suivi->update([
                'statut' => 'REPORTE',
                'date_prevue' => $validatedData['nouvelle_date'],
                'contenu_echange' => $suivi->contenu_echange .
                    "\n[REPORTÉ] " . ($validatedData['motif_report'] ?? 'Report sans motif') .
                    " - " . now()->format('d/m/Y H:i'),
                'updated_by' => auth()->id(),
            ]);

            $this->loadSuiviRelanceRelations($suivi);

            return $this->sendSuccessResponse("Relance reportée avec succès", $suivi);
        } catch (ValidationException $e) {
            return $this->sendErrorResponse("Erreur de validation", $e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les suivis par statut pour un tiers
     */
    public function getByStatut($tiersId, $statut): \Illuminate\Http\JsonResponse
    {
        try {
            $suivis = SuiviRelanceTiers::with(['objetRelance'])
                                    ->byTiers($tiersId)
                                    ->byStatut($statut)
                                    ->orderBy('date_prevue', 'desc')
                                    ->get();

            return $this->sendSuccessResponse("Suivis de relance par statut", $suivis);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Obtenir les statistiques des relances d'un tiers
     */
    public function getStatistics($tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $stats = [
                'total' => SuiviRelanceTiers::byTiers($tiersId)->count(),
                'planifies' => SuiviRelanceTiers::byTiers($tiersId)->byStatut('PLANIFIE')->count(),
                'realises' => SuiviRelanceTiers::byTiers($tiersId)->byStatut('REALISE')->count(),
                'reportes' => SuiviRelanceTiers::byTiers($tiersId)->byStatut('REPORTE')->count(),
                'annules' => SuiviRelanceTiers::byTiers($tiersId)->byStatut('ANNULE')->count(),
                'en_retard' => SuiviRelanceTiers::byTiers($tiersId)->enRetard()->count(),
                'a_venir' => SuiviRelanceTiers::byTiers($tiersId)->aVenir()->count(),
                'prochaine_relance' => SuiviRelanceTiers::byTiers($tiersId)
                    ->aVenir()
                    ->orderBy('date_prevue')
                    ->first(['date_prevue', 'priorite'])
            ];

            return $this->sendSuccessResponse("Statistiques des relances", $stats);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }

    /**
     * Rechercher des suivis de relance
     */
    public function search(Request $request, $tiersId): \Illuminate\Http\JsonResponse
    {
        try {
            $query = SuiviRelanceTiers::with(['objetRelance'])
                                   ->byTiers($tiersId);

            if ($request->has('objet_relance_id') && !empty($request->objet_relance_id)) {
                $query->where('objet_relance_id', $request->objet_relance_id);
            }

            if ($request->has('priorite') && !empty($request->priorite)) {
                $query->byPriorite($request->priorite);
            }

            if ($request->has('statut') && !empty($request->statut)) {
                $query->byStatut($request->statut);
            }

            if ($request->has('date_debut') && !empty($request->date_debut)) {
                $query->where('date_prevue', '>=', $request->date_debut);
            }

            if ($request->has('date_fin') && !empty($request->date_fin)) {
                $query->where('date_prevue', '<=', $request->date_fin);
            }

            $suivis = $query->orderBy('date_prevue', 'desc')->get();

            return $this->sendSuccessResponse("Résultats de recherche", $suivis);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e->getMessage(), [], 500);
        }
    }
}