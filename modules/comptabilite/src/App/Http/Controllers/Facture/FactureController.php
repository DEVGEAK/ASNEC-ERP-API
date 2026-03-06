<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureService;
use Asnec\Comptabilite\App\Interfaces\Facture\IFactureHistoriqueService;
use Illuminate\Http\Request;

class FactureController extends ApiResponse
{
    protected IFactureService $factureService;
    protected IFactureHistoriqueService $historiqueService;

    public function __construct(IFactureService $factureService, IFactureHistoriqueService $historiqueService)
    {
        $this->factureService = $factureService;
        $this->historiqueService = $historiqueService;
    }

    /**
     * Récupérer l'historique d'un document
     */
    public function getHistorique(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $historique = $this->historiqueService->getHistorique($id);
            return $this->sendSuccessResponse("Historique du document", $historique);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getAllFactures(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getAllFactures();
            return $this->sendSuccessResponse("Liste des factures", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFactureByID($id): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getAllFactures($id);
            return $this->sendSuccessResponse("Detail d'une facture", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFacturesFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'etat_validation_interne',
                'statut_envoie_devis',
                'etat_validation_externe',
                'statut_envoie_facture',
                'etat_paiement',
                'type',
                'taux_applicable',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'reception_id',
                'patient_id',
                'mode_reglement_id',
                'created_by',
                'updated_by',
                'date_start',
                'date_end',
                'proposition_start',
                'proposition_end',
                'date_facture_start',
                'date_facture_end',
                'montant_min',
                'montant_max',
                'prestation_id',
                'sort_by',
                'sort_order',
            ]);

            $perPage = (int) $request->input('per_page', 20);

            $factures = $this->factureService->getFacturesWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des factures filtrées", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFacturePartiellementPaye(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFacturePartiellementPaye();
            return $this->sendSuccessResponse("Liste des acomptes", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFactureEnAttentePaiement(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFactureEnAttentePaiement();
            return $this->sendSuccessResponse("Liste des factures en attente", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFacturePaye(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFacturePaye();
            return $this->sendSuccessResponse("Liste des factures payées", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getFactureARembourse(): \Illuminate\Http\JsonResponse
    {
        try {
            $factures = $this->factureService->getFactureARembourse();
            return $this->sendSuccessResponse("Liste des factures à rembourser", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les factures clients
     */
    public function getFacturesClients(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'status',
                'type',
                'etat_validation_interne',
                'statut_envoie_facture',
                'statut_envoie_devis', // Pour les devis (proforma)
                'etat_paiement',
                'sort_by',
                'sort_order',
            ]);

            // Forcer le tag à 'client'
            $filters['tag'] = 'client';
            // Si type=avoir est demandé explicitement → n'afficher que les avoirs. Sinon → exclure les avoirs (liste factures)
            $requestedType = $filters['type'] ?? null;
            if ($requestedType !== null) {
                $types = is_array($requestedType) ? $requestedType : [$requestedType];
                if (in_array('avoir', $types, true)) {
                    $filters['type'] = ['avoir'];
                } else {
                    $filters['type'] = array_values(array_filter($types, fn($t) => $t !== 'avoir'));
                }
            }
            if (empty($filters['type'])) {
                $filters['type'] = ['proforma', 'facture'];
            }

            $perPage = (int) $request->input('per_page', 20);
            
            // Logger pour debug
            \Log::info('getFacturesClients appelé', [
                'filters' => $filters,
                'per_page' => $perPage
            ]);
            
            $factures = $this->factureService->getFacturesWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des factures clients", $factures);
        } catch (\Exception $e) {
            // Logger l'erreur avec plus de détails
            \Log::error('Erreur dans getFacturesClients', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les factures fournisseurs
     */
    public function getFacturesFournisseurs(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'search',
                'status',
                'type',
                'etat_validation_interne',
                'statut_envoie_facture',
                'etat_paiement',
                'sort_by',
                'sort_order',
            ]);

            // Forcer le tag à 'fournisseur'
            $filters['tag'] = 'fournisseur';
            // Si type=avoir est demandé explicitement → n'afficher que les avoirs. Sinon → exclure les avoirs (liste factures)
            $requestedType = $filters['type'] ?? null;
            if ($requestedType !== null) {
                $types = is_array($requestedType) ? $requestedType : [$requestedType];
                if (in_array('avoir', $types, true)) {
                    $filters['type'] = ['avoir'];
                } else {
                    $filters['type'] = array_values(array_filter($types, fn($t) => $t !== 'avoir'));
                }
            }
            if (empty($filters['type'])) {
                $filters['type'] = ['proforma', 'facture'];
            }

            $perPage = (int) $request->input('per_page', 20);
            
            // Logger pour debug
            \Log::info('getFacturesFournisseurs appelé', [
                'filters' => $filters,
                'per_page' => $perPage
            ]);
            
            $factures = $this->factureService->getFacturesWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des factures fournisseurs", $factures);
        } catch (\Exception $e) {
            // Logger l'erreur avec plus de détails
            \Log::error('Erreur dans getFacturesFournisseurs', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer un document par son ID
     */
    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $facture = $this->factureService->get($id);
            
            // S'assurer que les écritures comptables (facture + paiements + avoirs) sont bien chargées
            $facture->loadMissing([
                'ecrituresComptables.lignes.compte',
                'ecrituresComptables.journal',
                'ecritureComptable.lignes.compte',
                'ecritureComptable.journal',
                'paiments.ecrituresComptables.lignes.compte',
                'paiments.ecrituresComptables.journal',
                'avoirs.ecrituresComptables.lignes.compte',
                'avoirs.ecrituresComptables.journal',
            ]);
            
            // Debug: vérifier que les relations sont bien chargées
            \Log::info('Facture chargée', [
                'id' => $facture->id,
                'has_condition_reglement' => $facture->relationLoaded('conditionReglement'),
                'has_moyen_paiement' => $facture->relationLoaded('moyenPaiement'),
                'has_ecritures_comptables' => $facture->relationLoaded('ecrituresComptables'),
                'ecritures_count' => $facture->ecrituresComptables ? $facture->ecrituresComptables->count() : 0,
                'condition_reglement_id' => $facture->condition_reglement_id,
                'moyen_paiement_id' => $facture->moyen_paiement_id,
            ]);
            
            return $this->sendSuccessResponse("Détail du document", $facture);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer tous les documents avec filtres et pagination
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'type',
                'etat_validation_interne',
                'statut_envoie_devis',
                'etat_validation_externe',
                'statut_envoie_facture',
                'etat_paiement',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'reception_id',
                'patient_id',
            ]);
            
            $perPage = (int) $request->input('per_page', 20);
            
            $factures = $this->factureService->getAll($filters, $perPage);
            
            return $this->sendSuccessResponse("Liste des documents", $factures);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

