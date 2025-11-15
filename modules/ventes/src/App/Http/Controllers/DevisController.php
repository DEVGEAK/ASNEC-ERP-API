<?php

namespace Asnec\Ventes\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Ventes\App\Services\DevisService;
use Asnec\Raa\App\Models\Facture;
use Exception;
use Illuminate\Http\Request;

class DevisController extends ApiResponse
{
    protected DevisService $devisService;

    public function __construct(DevisService $devisService)
    {
        $this->devisService = $devisService;
    }

    /**
     * Liste des devis (sans pagination)
     */
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'status',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'mode_reglement_id',
                'date_proposition_debut',
                'date_proposition_fin',
                'search'
            ]);

            $devis = $this->devisService->filterDevis($filters);
            return $this->sendSuccessResponse("Liste des devis", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Liste des devis avec pagination
     */
    public function getDevisFiltered(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'status',
                'tiers_id',
                'lead_id',
                'opportunite_id',
                'mode_reglement_id',
                'date_proposition_debut',
                'date_proposition_fin',
                'search',
                'sort_by',
                'sort_order'
            ]);

            $perPage = $request->input('per_page', 20);
            $devis = $this->devisService->getDevisWithFilters($filters, $perPage);

            return $this->sendSuccessResponse("Liste des devis filtrés", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Afficher un devis spécifique
     */
    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getAllDevis($id);
            return $this->sendSuccessResponse("Devis trouvé", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer un nouveau devis
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'date_proposition' => 'nullable|date',
                'duree_validite' => 'nullable|integer',
                'mode_reglement_id' => 'nullable|exists:modes_reglement,id',
                'date_expedition' => 'nullable|date',
                'date_livraison' => 'nullable|date',
                'note_public' => 'nullable|string',
                'note_privee' => 'nullable|string',
                'titre' => 'nullable|string|max:255',
                'code' => 'nullable|string|max:255|unique:factures,code',
                'montant_total' => 'nullable|numeric',
                'montant_a_payer' => 'nullable|numeric',
                'montant_reduction' => 'nullable|numeric',
                'status' => 'nullable|in:en attente,commandee,validee,payée,partielle,a rembourse',
                'taux_applicable' => 'nullable|in:taux global,taux partiel,standard',
            ]);

            $devis = $this->devisService->createDevis($validated);
            return $this->sendSuccessResponse("Devis créé avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un devis
     */
    public function update(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validated = $request->validate([
                'tiers_id' => 'nullable|exists:tiers,id',
                'lead_id' => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
                'date_proposition' => 'nullable|date',
                'duree_validite' => 'nullable|integer',
                'mode_reglement_id' => 'nullable|exists:modes_reglement,id',
                'date_expedition' => 'nullable|date',
                'date_livraison' => 'nullable|date',
                'note_public' => 'nullable|string',
                'note_privee' => 'nullable|string',
                'titre' => 'nullable|string|max:255',
                'code' => 'nullable|string|max:255|unique:factures,code,' . $id,
                'montant_total' => 'nullable|numeric',
                'montant_a_payer' => 'nullable|numeric',
                'montant_reduction' => 'nullable|numeric',
                'status' => 'nullable|in:en attente,commandee,validee,payée,partielle,a rembourse',
                'taux_applicable' => 'nullable|in:taux global,taux partiel,standard',
            ]);

            $devis = $this->devisService->updateDevis($validated, $id);
            return $this->sendSuccessResponse("Devis mis à jour avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un devis
     */
    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = Facture::where('type', 'proforma')->findOrFail($id);

            $devis->updated_by = auth()->id();
            $devis->save();
            $devis->delete();

            return $this->sendSuccessResponse("Devis supprimé avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les devis en attente
     */
    public function getDevisEnAttente(): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getDevisEnAttente();
            return $this->sendSuccessResponse("Liste des devis en attente", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les devis validés
     */
    public function getDevisValides(): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getDevisValides();
            return $this->sendSuccessResponse("Liste des devis validés", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les devis par statut
     */
    public function getDevisByStatus($status): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->getDevisByStatus($status);
            return $this->sendSuccessResponse("Liste des devis avec le statut: {$status}", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Confirmer un devis (passer en statut "commandee" et créer une commande)
     */
    public function confirmer($id): \Illuminate\Http\JsonResponse
    {
        try {
            $devis = $this->devisService->confirmerDevis($id);
            return $this->sendSuccessResponse("Devis confirmé et commande créée avec succès", $devis);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
