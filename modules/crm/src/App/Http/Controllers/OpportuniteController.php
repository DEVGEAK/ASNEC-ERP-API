<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Crm\App\Interfaces\IOpportuniteService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class OpportuniteController extends ApiResponse
{
    protected $opportuniteService;

    public function __construct(IOpportuniteService $opportuniteService)
    {
        $this->opportuniteService = $opportuniteService;
    }

    /**
     * Liste des opportunités
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'etape_pipeline',
                'priorite',
                'type_opportunite',
                'lead_id',
                'tiers_id',
                'montant_min',
                'montant_max',
                'date_cloture_debut',
                'date_cloture_fin',
                'search'
            ]);

            $opportunites = $this->opportuniteService->getAllOpportunites($filters);

            return $this->sendSuccessResponse('Liste des opportunités récupérée avec succès', $opportunites);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les opportunités avec pagination et filtres avancés
     */
    public function getOpportunitesFiltered(Request $request): JsonResponse
    {
        try {
            // Récupérer tous les filtres, y compris les tableaux
            $filters = [
                'search' => $request->input('search'),
                'type_opportunite' => $request->input('type_opportunite'),
                'etape_pipeline' => $request->input('etape_pipeline'),
                'priorite' => $request->input('priorite'),
                'tiers_id' => $request->input('tiers_id'),
                'lead_id' => $request->input('lead_id'),
                'montant_min' => $request->input('montant_min'),
                'montant_max' => $request->input('montant_max'),
                'probabilite_min' => $request->input('probabilite_min'),
                'probabilite_max' => $request->input('probabilite_max'),
                'date_start' => $request->input('date_start'),
                'date_end' => $request->input('date_end'),
                'sort_by' => $request->input('sort_by'),
                'sort_order' => $request->input('sort_order'),
                // Filtres du lead (tableaux)
                'source_leads_id' => $request->input('source_leads_id', []),
                'secteur_activite_id' => $request->input('secteur_activite_id', []),
                'type' => $request->input('type', []),
                'taille' => $request->input('taille', []),
                'interet' => $request->input('interet', [])
            ];

            // Nettoyer les filtres vides
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '' && (!is_array($value) || count($value) > 0);
            });

            \Illuminate\Support\Facades\Log::info('=== FILTRES REÇUS BACKEND OPPORTUNITÉS ===', [
                'all_inputs' => $request->all(),
                'filters' => $filters
            ]);

            $perPage = $request->input('per_page', 20);
            $opportunites = $this->opportuniteService->getOpportunitesWithFilters($filters, $perPage);

            \Illuminate\Support\Facades\Log::info('=== RÉSULTATS FILTRAGE OPPORTUNITÉS ===', [
                'total' => $opportunites->total(),
                'count' => $opportunites->count(),
                'per_page' => $perPage
            ]);

            return $this->sendSuccessResponse('Liste des opportunités filtrées', $opportunites);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("OpportuniteController::getOpportunitesFiltered - Erreur", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Afficher une opportunité
     */
    public function show($id): JsonResponse
    {
        try {
            $opportunite = $this->opportuniteService->getOpportuniteById((int)$id);
            return $this->sendSuccessResponse('Opportunité récupérée avec succès', $opportunite);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer une opportunité
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_opportunite' => 'required|string|max:255',
                'lead_id' => 'nullable|exists:leads,id',
                'tiers_id' => 'nullable|exists:tiers,id',
                'type_opportunite' => 'required|in:Nouveau client,Upsell,Renouvellement,Cross-sell',
                'date_cloture_prevue' => 'required|date',
                'budget_estimatif' => 'required|numeric|min:0',
                'priorite' => 'nullable|in:Critique,Haute,Moyenne,Basse',
                'description' => 'nullable|string',
                'prochaine_action' => 'nullable|string',
                'date_prochaine_action' => 'nullable|date',
            ]);

            $opportunite = $this->opportuniteService->createOpportunite($validated);

            return $this->sendSuccessResponse('Opportunité créée avec succès', $opportunite, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendErrorResponse('Données de validation échouées', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la création de l\'opportunité', $e->getMessage());
        }
    }

    /**
     * Mettre à jour une opportunité
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_opportunite' => 'sometimes|string|max:255',
                'lead_id' => 'nullable|exists:leads,id',
                'tiers_id' => 'nullable|exists:tiers,id',
                'type_opportunite' => 'sometimes|in:Nouveau client,Upsell,Renouvellement,Cross-sell',
                'date_cloture_prevue' => 'sometimes|date',
                'budget_estimatif' => 'sometimes|numeric|min:0',
                'budget_valide' => 'nullable|numeric|min:0',
                'priorite' => 'nullable|in:Critique,Haute,Moyenne,Basse',
                'description' => 'nullable|string',
                'raison_perte_id' => 'nullable|exists:raison_perte,id',
                'prochaine_action' => 'nullable|string',
                'date_prochaine_action' => 'nullable|date',
            ]);

            $opportunite = $this->opportuniteService->updateOpportunite((int)$id, $validated);

            return $this->sendSuccessResponse('Opportunité mise à jour avec succès', $opportunite);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendErrorResponse('Données de validation échouées', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la mise à jour de l\'opportunité', $e->getMessage());
        }
    }

    /**
     * Supprimer une opportunité
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->opportuniteService->deleteOpportunite((int)$id);
            return $this->sendSuccessResponse('Opportunité supprimée avec succès', null);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la suppression de l\'opportunité', $e->getMessage());
        }
    }

    /**
     * Créer une opportunité depuis un lead
     */
    public function createFromLead(Request $request, $leadId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_opportunite' => 'nullable|string|max:255',
                'tiers_id' => 'nullable|exists:tiers,id',
                'type_opportunite' => 'nullable|in:Nouveau client,Upsell,Renouvellement,Cross-sell',
                'date_cloture_prevue' => 'nullable|date',
                'budget_estimatif' => 'nullable|numeric|min:0',
                'description' => 'nullable|string',
            ]);

            $opportunite = $this->opportuniteService->createFromLead((int)$leadId, $validated);

            return $this->sendSuccessResponse('Opportunité créée depuis le lead avec succès', $opportunite, 201);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la conversion du lead', $e->getMessage());
        }
    }

    /**
     * Changer l'étape du pipeline
     */
    public function changerEtape(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'etape_pipeline' => 'required|in:QUALIFIE,PROPOSITION,NEGOCIATION,GAGNE,PERDU,STANDBY',
                'data' => 'nullable|array',
            ]);

            $opportunite = $this->opportuniteService->changerEtapePipeline(
                (int)$id,
                $validated['etape_pipeline'],
                $validated['data'] ?? null
            );

            return $this->sendSuccessResponse('Étape du pipeline modifiée avec succès', $opportunite);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors du changement d\'étape', $e->getMessage());
        }
    }

    /**
     * Marquer comme gagnée
     */
    public function gagner(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'date_cloture_reelle' => 'nullable|date',
                'budget_valide' => 'nullable|numeric|min:0',
            ]);

            $opportunite = $this->opportuniteService->gagnerOpportunite((int)$id, $validated);

            return $this->sendSuccessResponse('Opportunité marquée comme gagnée', $opportunite);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors du marquage comme gagnée', $e->getMessage());
        }
    }

    /**
     * Marquer comme perdue
     */
    public function perdre(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'raison_perte_id' => 'required|exists:raison_perte,id',
                'competitor_id' => 'nullable|exists:competitors,id',
            ]);

            $opportunite = $this->opportuniteService->perdreOpportunite(
                (int)$id,
                $validated['raison_perte_id'],
                $validated['competitor_id'] ?? null
            );

            return $this->sendSuccessResponse('Opportunité marquée comme perdue', $opportunite);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors du marquage comme perdue', $e->getMessage());
        }
    }

    /**
     * Statistiques
     */
    public function statistiques(Request $request): JsonResponse
    {
        try {
            $filters = $request->only(['periode', 'date_debut', 'date_fin']);
            $stats = $this->opportuniteService->getStatistiques($filters);

            return $this->sendSuccessResponse('Statistiques récupérées avec succès', $stats);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la récupération des statistiques', $e->getMessage());
        }
    }

    /**
     * Opportunités d'un lead
     */
    public function parLead($leadId): JsonResponse
    {
        try {
            $opportunites = $this->opportuniteService->getOpportunitesParLead((int)$leadId);
            return $this->sendSuccessResponse('Opportunités du lead récupérées', $opportunites);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la récupération', $e->getMessage());
        }
    }

    /**
     * Ajouter un concurrent
     */
    public function ajouterCompetitor(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'competitor_id' => 'required|exists:competitors,id',
                'phase_identification' => 'required|in:Qualification,Proposition,Négociation',
                'niveau_menace' => 'nullable|in:Faible,Moyen,Élevé',
                'prix_concurrent' => 'nullable|numeric',
                'avantages_concurrent' => 'nullable|string',
                'nos_avantages' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            $competitorId = $validated['competitor_id'];
            unset($validated['competitor_id']);

            $opportunite = $this->opportuniteService->ajouterCompetitor((int)$id, (int)$competitorId, $validated);

            return $this->sendSuccessResponse('Concurrent ajouté avec succès', $opportunite);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de l\'ajout du concurrent', $e->getMessage());
        }
    }

    /**
     * Retirer un concurrent
     */
    public function retirerCompetitor($id, $competitorId): JsonResponse
    {
        try {
            $opportunite = $this->opportuniteService->retirerCompetitor((int)$id, (int)$competitorId);
            return $this->sendSuccessResponse('Concurrent retiré avec succès', $opportunite);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors du retrait du concurrent', $e->getMessage());
        }
    }

    /**
     * Historique
     */
    public function historique($id): JsonResponse
    {
        try {
            $historique = $this->opportuniteService->getHistorique((int)$id);
            return $this->sendSuccessResponse('Historique récupéré avec succès', $historique);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Erreur lors de la récupération de l\'historique', $e->getMessage());
        }
    }
}
