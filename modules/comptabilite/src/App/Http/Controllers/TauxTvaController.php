<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\ITauxTvaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class TauxTvaController extends Controller
{
    protected ITauxTvaService $tauxTvaService;

    public function __construct(ITauxTvaService $tauxTvaService)
    {
        $this->tauxTvaService = $tauxTvaService;
    }

    /**
     * Liste tous les taux de TVA
     */
    public function index(): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->all();
            return response()->json([
                'status' => true,
                'data' => $taux
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un taux de TVA spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->find($id);
            return response()->json([
                'status' => true,
                'data' => $taux
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Crée un nouveau taux de TVA
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|exists:entreprises,id',
                'code' => 'required|string|max:20',
                'libelle' => 'required|string|max:100',
                'taux_pourcentage' => 'required|numeric|min:0|max:100',
                'type_tva' => 'required|in:standard,reduit,exonere,hors_champ',
                'date_debut_validite' => 'required|date',
                'date_fin_validite' => 'nullable|date|after:date_debut_validite',
                'par_defaut' => 'boolean',
                'actif' => 'boolean',
                'compte_tva_collectee_id' => 'nullable|exists:plan_comptable,id',
                'compte_tva_deductible_id' => 'nullable|exists:plan_comptable,id',
                'compte_tva_a_decaisser_id' => 'nullable|exists:plan_comptable,id',
                'ordre_affichage' => 'nullable|integer',
                'description' => 'nullable|string'
            ]);

            $taux = $this->tauxTvaService->create($validated);

            return response()->json([
                'status' => true,
                'data' => $taux,
                'msg' => 'Taux de TVA créé avec succès'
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
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour un taux de TVA
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'sometimes|string|max:20',
                'libelle' => 'sometimes|string|max:100',
                'taux_pourcentage' => 'sometimes|numeric|min:0|max:100',
                'type_tva' => 'sometimes|in:standard,reduit,exonere,hors_champ',
                'date_debut_validite' => 'sometimes|date',
                'date_fin_validite' => 'nullable|date|after:date_debut_validite',
                'par_defaut' => 'boolean',
                'actif' => 'boolean',
                'compte_tva_collectee_id' => 'nullable|exists:plan_comptable,id',
                'compte_tva_deductible_id' => 'nullable|exists:plan_comptable,id',
                'compte_tva_a_decaisser_id' => 'nullable|exists:plan_comptable,id',
                'ordre_affichage' => 'nullable|integer',
                'description' => 'nullable|string'
            ]);

            $taux = $this->tauxTvaService->update($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $taux,
                'msg' => 'Taux de TVA mis à jour avec succès'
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
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime un taux de TVA
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->tauxTvaService->delete($id);
            return response()->json([
                'status' => true,
                'msg' => 'Taux de TVA supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taux actifs
     */
    public function actifs(): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->getActifs();
            return response()->json([
                'status' => true,
                'data' => $taux
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taux valides aujourd'hui
     */
    public function validesAujourdhui(): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->getValidesAujourdhui();
            return response()->json([
                'status' => true,
                'data' => $taux
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taux par entreprise
     */
    public function byEntreprise($entrepriseId): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->getByEntreprise($entrepriseId);
            return response()->json([
                'status' => true,
                'data' => $taux
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère le taux par défaut d'une entreprise
     */
    public function tauxParDefaut($entrepriseId): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->getTauxParDefaut($entrepriseId);
            return response()->json([
                'status' => true,
                'data' => $taux
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active/Désactive un taux
     */
    public function toggleActif($id): JsonResponse
    {
        try {
            $taux = $this->tauxTvaService->toggleActif($id);
            return response()->json([
                'status' => true,
                'data' => $taux,
                'msg' => 'Statut modifié avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }
}
