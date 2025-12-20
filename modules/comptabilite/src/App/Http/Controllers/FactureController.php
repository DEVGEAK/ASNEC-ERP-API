<?php

namespace Asnec\Comptabilite\App\Http\Controllers\Facture;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Services\Facture\FactureService;
use Asnec\Comptabilite\App\Services\Facture\FactureCreationPaiementService;
use Illuminate\Http\Request;

class FactureController extends ApiResponse
{
    protected FactureService $factureService;
    protected FactureCreationPaiementService $factureCreationPaiementService;

    public function __construct(
        FactureService $factureService,
        FactureCreationPaiementService $factureCreationPaiementService
    ) {
        $this->factureService = $factureService;
        $this->factureCreationPaiementService = $factureCreationPaiementService;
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
                'status',
                'type',
                'tag',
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
            // Ne pas forcer le type par défaut si fourni (permet de filtrer par proforma)
            // $filters['type'] = $filters['type'] ?? 'facture';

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
            $filters['type'] = $filters['type'] ?? 'facture';

            $perPage = (int) $request->input('per_page', 20);
            $factures = $this->factureService->getFacturesWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des factures fournisseurs", $factures);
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
     * Créer et payer une facture en une seule opération
     *
     * Cette méthode crée une facture avec ses prestations, la valide automatiquement,
     * enregistre le paiement, et génère toutes les écritures comptables nécessaires
     * (écriture de facture + écriture de paiement) de manière atomique.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function creerEtPayerFacture(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Valider la requête
            $validated = $request->validate([
                'type_tiers' => 'required|in:CLIENT,FOURNISSEUR',
                'tiers_id' => 'required|integer|exists:tiers,id',
                'entreprise_id' => 'nullable|integer|exists:entreprises,id',
                'date_facture' => 'nullable|date',
                'date_echeance' => 'nullable|date',
                'numero_facture' => 'nullable|string',
                'code' => 'nullable|string',
                'titre' => 'nullable|string',
                'note_public' => 'nullable|string',
                'note_privee' => 'nullable|string',

                // Prestations
                'prestations' => 'required|array|min:1',
                'prestations.*.prestation_id' => 'required|integer',
                'prestations.*.categorie_prestation_id' => 'nullable|integer',
                'prestations.*.quantite' => 'required|numeric|min:0.01',
                'prestations.*.prix_unitaire' => 'required|numeric|min:0',
                'prestations.*.designation' => 'nullable|string',
                'prestations.*.taxes' => 'nullable|array',
                'prestations.*.taxes.*.taxe_id' => 'required|integer',
                'prestations.*.taxes.*.taux' => 'required|numeric|min:0',
                'prestations.*.taxes.*.montant' => 'required|numeric|min:0',

                // Paiement
                'paiement' => 'required|array',
                'paiement.moyen_paiement_id' => 'required|integer|exists:moyens_paiement,id',
                'paiement.date_paiement' => 'required|date',
                'paiement.reference' => 'nullable|string',
                'paiement.notes' => 'nullable|string',
            ]);

            // Appeler le service
            $result = $this->factureCreationPaiementService->creerEtPayerFacture($validated);

            return $this->sendSuccessResponse(
                $result['message'],
                [
                    'facture' => $result['facture'],
                    'paiement' => $result['paiement'],
                    'ecriture_facture' => [
                        'id' => $result['ecriture_facture']->id,
                        'identifiant' => $result['ecriture_facture']->identifiant,
                        'journal_code' => $result['ecriture_facture']->journal->code ?? null,
                        'total_debit' => $result['ecriture_facture']->total_debit,
                        'total_credit' => $result['ecriture_facture']->total_credit,
                        'est_equilibree' => $result['ecriture_facture']->est_equilibree,
                    ],
                    'ecriture_paiement' => [
                        'id' => $result['ecriture_paiement']->id,
                        'identifiant' => $result['ecriture_paiement']->identifiant,
                        'journal_code' => $result['ecriture_paiement']->journal->code ?? null,
                        'total_debit' => $result['ecriture_paiement']->total_debit,
                        'total_credit' => $result['ecriture_paiement']->total_credit,
                        'est_equilibree' => $result['ecriture_paiement']->est_equilibree,
                    ],
                ]
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendValidationErrorResponse($e->errors());
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

