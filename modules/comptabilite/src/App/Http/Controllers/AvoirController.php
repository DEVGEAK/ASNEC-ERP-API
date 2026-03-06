<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Services\AvoirService;
use App\Http\Controllers\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AvoirController extends ApiResponse
{

    protected AvoirService $avoirService;

    public function __construct(AvoirService $avoirService)
    {
        $this->avoirService = $avoirService;
    }

    /**
     * Créer un avoir total
     * 
     * POST /api/v1/comptabilite/avoir/total
     */
    public function creerAvoirTotal(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'facture_origine_id' => 'required|integer|exists:factures,id',
                'motif' => 'required|string|in:retour_marchandise,erreur_facturation,geste_commercial,annulation,rabais_posterieur,autre',
                'description' => 'nullable|string'
            ]);

            $result = $this->avoirService->creerAvoirTotal(
                $validated['facture_origine_id'],
                $validated['motif'],
                $validated['description'] ?? null
            );

            return $this->sendSuccessResponse('Avoir total créé avec succès', $result);
            
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer un avoir partiel
     * 
     * POST /api/v1/comptabilite/avoir/partiel
     */
    public function creerAvoirPartiel(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'facture_origine_id' => 'required|integer|exists:factures,id',
                'lignes_a_avoir' => 'required|array|min:1',
                'lignes_a_avoir.*.facture_prestation_id' => 'required|integer|exists:facture_prestations,id',
                'lignes_a_avoir.*.quantite_avoir' => 'required|integer|min:1',
                'motif' => 'required|string|in:retour_marchandise,erreur_facturation,geste_commercial,annulation,rabais_posterieur,autre',
                'description' => 'nullable|string'
            ]);

            $result = $this->avoirService->creerAvoirPartiel(
                $validated['facture_origine_id'],
                $validated['lignes_a_avoir'],
                $validated['motif'],
                $validated['description'] ?? null
            );

            return $this->sendSuccessResponse('Avoir partiel créé avec succès', $result);
            
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Valider un avoir (brouillon → validé).
     * Génère l'écriture comptable et impute sur la facture d'origine si présente.
     *
     * POST /api/v1/comptabilite/avoir/{id}/valider
     */
    public function validerAvoir(Request $request, int $id): JsonResponse
    {
        try {
            $userId = $request->user()?->id;
            $result = $this->avoirService->validerAvoir($id, $userId);
            return $this->sendSuccessResponse('Avoir validé avec succès', $result);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }

    /**
     * Créer une note de crédit
     * 
     * POST /api/v1/comptabilite/avoir/note-credit
     */
    public function creerNoteCredit(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'tiers_id' => 'required|integer|exists:tiers,id',
                'tag' => 'required|string|in:client,fournisseur',
                'montant' => 'required|numeric|min:0.01',
                'motif' => 'required|string|in:retour_marchandise,erreur_facturation,geste_commercial,annulation,rabais_posterieur,autre',
                'description' => 'nullable|string'
            ]);

            $result = $this->avoirService->creerNoteCredit(
                $validated['tiers_id'],
                $validated['tag'],
                $validated['montant'],
                $validated['motif'],
                $validated['description'] ?? null
            );

            return $this->sendSuccessResponse('Note de crédit créée avec succès', $result);
            
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Rembourser un avoir
     * 
     * POST /api/v1/comptabilite/avoir/{id}/rembourser
     */
    public function rembourserAvoir(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'moyen_paiement_id' => 'required|integer|exists:moyen_paiement,id',
                'journal_id' => 'nullable|integer|exists:journaux_comptables,id'
            ]);

            $result = $this->avoirService->rembourserAvoir(
                $id,
                $validated['moyen_paiement_id'],
                $validated['journal_id'] ?? null
            );

            return $this->sendSuccessResponse('Avoir remboursé avec succès', $result);
            
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Imputer un avoir sur une facture
     * 
     * POST /api/v1/comptabilite/avoir/{id}/imputer
     */
    public function imputerAvoir(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'facture_id' => 'required|integer|exists:factures,id',
                'montant' => 'nullable|numeric|min:0.01'
            ]);

            $result = $this->avoirService->imputerAvoir(
                $id,
                $validated['facture_id'],
                $validated['montant'] ?? null
            );

            return $this->sendSuccessResponse('Avoir imputé avec succès', $result);
            
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
