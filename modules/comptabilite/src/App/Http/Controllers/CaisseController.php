<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\ICaisseService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaisseController extends Controller
{
    public function __construct(
        protected ICaisseService $service
    ) {}

    /**
     * Liste toutes les caisses
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'est_active' => $request->input('est_active'),
                'entreprise_id' => $request->input('entreprise_id'),
                'type_caisse' => $request->input('type_caisse'),
                'responsable_id' => $request->input('responsable_id'),
                'sort_by' => $request->input('sort_by', 'libelle_caisse'),
                'sort_order' => $request->input('sort_order', 'asc'),
            ];

            $caisses = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Caisses récupérées avec succès',
                'data' => $caisses
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des caisses',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une caisse spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $caisse = $this->service->show($id);

            if (!$caisse) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Caisse non trouvée'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Caisse récupérée avec succès',
                'data' => $caisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de la caisse',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée une nouvelle caisse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|exists:entreprises,id',
                'code_caisse' => 'nullable|string|max:20|unique:caisses,code_caisse',
                'libelle_caisse' => 'required|string|max:100',
                'type_caisse' => 'required|in:principale,secondaire,petite_caisse',
                'localisation' => 'nullable|string|max:100',
                'compte_comptable_id' => 'required|exists:plan_comptable,id',
                'journal_id' => 'nullable|exists:journaux_comptables,id',
                'devise_id' => 'required|exists:devises,id',
                'solde_initial' => 'nullable|numeric|min:0',
                'plafond_maximum' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',
                'necessite_justificatif' => 'boolean',
                'inventaire_obligatoire' => 'boolean',
                'frequence_inventaire' => 'nullable|in:quotidien,hebdomadaire,mensuel',
                'dernier_inventaire' => 'nullable|date',
                'est_active' => 'boolean',
                'notes' => 'nullable|string',
            ]);

            $caisse = $this->service->store($validated);

            return response()->json([
                'status' => true,
                'msg' => 'Caisse créée avec succès',
                'data' => $caisse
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
                'msg' => 'Erreur lors de la création de la caisse',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour une caisse existante
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'sometimes|exists:entreprises,id',
                'code_caisse' => 'sometimes|string|max:20|unique:caisses,code_caisse,' . $id,
                'libelle_caisse' => 'sometimes|required|string|max:100',
                'type_caisse' => 'sometimes|in:principale,secondaire,petite_caisse',
                'localisation' => 'nullable|string|max:100',
                'compte_comptable_id' => 'sometimes|exists:plan_comptable,id',
                'journal_id' => 'nullable|exists:journaux_comptables,id',
                'devise_id' => 'sometimes|exists:devises,id',
                'solde_initial' => 'nullable|numeric|min:0',
                'plafond_maximum' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',
                'necessite_justificatif' => 'boolean',
                'inventaire_obligatoire' => 'boolean',
                'frequence_inventaire' => 'nullable|in:quotidien,hebdomadaire,mensuel',
                'dernier_inventaire' => 'nullable|date',
                'est_active' => 'boolean',
                'notes' => 'nullable|string',
            ]);

            $caisse = $this->service->update($id, $validated);

            return response()->json([
                'status' => true,
                'msg' => 'Caisse mise à jour avec succès',
                'data' => $caisse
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
                'msg' => 'Erreur lors de la mise à jour de la caisse',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime une caisse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Caisse supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de la caisse',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les caisses actives
     */
    public function getActives(): JsonResponse
    {
        try {
            $caisses = $this->service->getActives();

            return response()->json([
                'status' => true,
                'msg' => 'Caisses actives récupérées avec succès',
                'data' => $caisses
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des caisses actives',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive une caisse
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $caisse = $this->service->toggleActif($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut modifié avec succès',
                'data' => $caisse
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la modification du statut',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les types de caisses disponibles
     */
    public function getTypes(): JsonResponse
    {
        try {
            $types = $this->service->getTypes();

            return response()->json([
                'status' => true,
                'msg' => 'Types de caisses récupérés avec succès',
                'data' => $types
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des types',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}

