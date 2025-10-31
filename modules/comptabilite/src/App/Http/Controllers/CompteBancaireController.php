<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\ICompteBancaireService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompteBancaireController extends Controller
{
    public function __construct(
        protected ICompteBancaireService $service
    ) {}

    /**
     * Liste tous les comptes bancaires
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'est_actif' => $request->input('est_actif'),
                'entreprise_id' => $request->input('entreprise_id'),
                'banque_id' => $request->input('banque_id'),
                'type_compte' => $request->input('type_compte'),
                'sort_by' => $request->input('sort_by', 'date_ouverture'),
                'sort_order' => $request->input('sort_order', 'desc'),
            ];

            $comptes = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Comptes bancaires récupérés avec succès',
                'data' => $comptes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des comptes bancaires',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un compte bancaire spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $compte = $this->service->show($id);

            if (!$compte) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Compte bancaire non trouvé'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Compte bancaire récupéré avec succès',
                'data' => $compte
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération du compte bancaire',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée un nouveau compte bancaire
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|exists:entreprises,id',
                'banque_id' => 'required|exists:banques,id',
                'libelle_compte' => 'required|string|max:150',
                'numero_compte' => 'required|string|max:50',
                'cle_rib' => 'nullable|string|max:2',
                'iban' => 'nullable|string|max:34',
                'code_swift_agence' => 'nullable|string|max:11',
                'agence' => 'nullable|string|max:100',
                'adresse_agence' => 'nullable|string',
                'devise_id' => 'required|exists:devises,id',
                'compte_comptable_id' => 'required|exists:plan_comptable,id',
                'journal_id' => 'nullable|exists:journaux_comptables,id',
                'type_compte' => 'required|in:courant,epargne,depot_termes',
                'solde_initial' => 'nullable|numeric',
                'date_ouverture' => 'required|date',
                'date_cloture' => 'nullable|date|after:date_ouverture',
                'est_compte_principal' => 'boolean',
                'autoriser_decouvert' => 'boolean',
                'montant_decouvert_autorise' => 'nullable|numeric|min:0',
                'taux_agios' => 'nullable|numeric|min:0|max:100',
                'synchronisation_bancaire' => 'boolean',
                'dernier_rapprochement' => 'nullable|date',
                'est_actif' => 'boolean',
                'notes' => 'nullable|string',
            ]);

            $compte = $this->service->store($validated);

            return response()->json([
                'status' => true,
                'msg' => 'Compte bancaire créé avec succès',
                'data' => $compte
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création du compte bancaire',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour un compte bancaire existant
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'sometimes|exists:entreprises,id',
                'banque_id' => 'sometimes|exists:banques,id',
                'libelle_compte' => 'sometimes|required|string|max:150',
                'numero_compte' => 'sometimes|required|string|max:50',
                'cle_rib' => 'nullable|string|max:2',
                'iban' => 'nullable|string|max:34',
                'code_swift_agence' => 'nullable|string|max:11',
                'agence' => 'nullable|string|max:100',
                'adresse_agence' => 'nullable|string',
                'devise_id' => 'sometimes|exists:devises,id',
                'compte_comptable_id' => 'sometimes|exists:plan_comptable,id',
                'journal_id' => 'nullable|exists:journaux_comptables,id',
                'type_compte' => 'sometimes|in:courant,epargne,depot_termes',
                'solde_initial' => 'nullable|numeric',
                'date_ouverture' => 'sometimes|date',
                'date_cloture' => 'nullable|date|after:date_ouverture',
                'est_compte_principal' => 'boolean',
                'autoriser_decouvert' => 'boolean',
                'montant_decouvert_autorise' => 'nullable|numeric|min:0',
                'taux_agios' => 'nullable|numeric|min:0|max:100',
                'synchronisation_bancaire' => 'boolean',
                'dernier_rapprochement' => 'nullable|date',
                'est_actif' => 'boolean',
                'notes' => 'nullable|string',
            ]);

            $compte = $this->service->update($id, $validated);

            return response()->json([
                'status' => true,
                'msg' => 'Compte bancaire mis à jour avec succès',
                'data' => $compte
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du compte bancaire',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime un compte bancaire
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Compte bancaire supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du compte bancaire',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les comptes bancaires actifs
     */
    public function getActives(): JsonResponse
    {
        try {
            $comptes = $this->service->getActives();

            return response()->json([
                'status' => true,
                'msg' => 'Comptes bancaires actifs récupérés avec succès',
                'data' => $comptes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des comptes bancaires actifs',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive un compte bancaire
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $compte = $this->service->toggleActif($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut modifié avec succès',
                'data' => $compte
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la modification du statut',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}
