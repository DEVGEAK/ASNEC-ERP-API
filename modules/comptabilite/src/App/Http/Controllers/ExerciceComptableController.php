<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Http\Requests\StoreExerciceComptableRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateExerciceComptableRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExerciceComptableController extends Controller
{
    /**
     * Liste tous les exercices comptables
     */
    public function index(Request $request): JsonResponse
    {
        $query = ExerciceComptable::with(['entreprise', 'devise', 'exercicePrecedent', 'ouvertPar', 'cloturePar', 'reprisPar']);

        // Filtrer par entreprise si spécifié
        if ($request->has('entreprise_id')) {
            $query->where('entreprise_id', $request->entreprise_id);
        }

        // Filtrer par statut si spécifié
        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        // Recherche
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code_exercice', 'like', "%{$search}%")
                  ->orWhere('libelle', 'like', "%{$search}%")
                  ->orWhere('numero_exercice', 'like', "%{$search}%");
            });
        }

        $exercices = $query->orderBy('numero_exercice', 'desc')->get();

        return response()->json([
            'status' => true,
            'data' => $exercices
        ]);
    }

    /**
     * Créer un nouvel exercice comptable
     */
    public function store(StoreExerciceComptableRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Si c'est marqué comme exercice courant, désactiver les autres
            if ($request->est_exercice_courant) {
                ExerciceComptable::where('entreprise_id', $request->entreprise_id)
                    ->update(['est_exercice_courant' => false]);
            }

            $exercice = ExerciceComptable::create($request->validated());

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Exercice comptable créé avec succès',
                'data' => $exercice->load(['entreprise', 'devise', 'exercicePrecedent', 'reprisPar'])
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création de l\'exercice comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher un exercice comptable
     */
    public function show(int $id): JsonResponse
    {
        $exercice = ExerciceComptable::with([
            'entreprise',
            'devise',
            'exercicePrecedent',
            'exercicesSuivants',
            'ouvertPar',
            'cloturePar',
            'reprisPar'
        ])->find($id);

        if (!$exercice) {
            return response()->json([
                'status' => false,
                'msg' => 'Exercice comptable introuvable'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $exercice
        ]);
    }

    /**
     * Mettre à jour un exercice comptable
     */
    public function update(UpdateExerciceComptableRequest $request, int $id): JsonResponse
    {
        try {
            $exercice = ExerciceComptable::find($id);

            if (!$exercice) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Exercice comptable introuvable'
                ], 404);
            }

            // Vérifier si l'exercice est verrouillé
            if ($exercice->verrouille && !$request->has('verrouille')) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Impossible de modifier un exercice verrouillé'
                ], 403);
            }

            DB::beginTransaction();

            // Si c'est marqué comme exercice courant, désactiver les autres
            if ($request->has('est_exercice_courant') && $request->est_exercice_courant) {
                ExerciceComptable::where('entreprise_id', $exercice->entreprise_id)
                    ->where('id', '!=', $id)
                    ->update(['est_exercice_courant' => false]);
            }

            $exercice->update($request->validated());

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Exercice comptable mis à jour avec succès',
                'data' => $exercice->load(['entreprise', 'devise', 'exercicePrecedent', 'reprisPar'])
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de l\'exercice comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un exercice comptable
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $exercice = ExerciceComptable::find($id);

            if (!$exercice) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Exercice comptable introuvable'
                ], 404);
            }

            // Vérifier si l'exercice est verrouillé
            if ($exercice->verrouille) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Impossible de supprimer un exercice verrouillé'
                ], 403);
            }

            // Vérifier s'il y a des exercices suivants
            if ($exercice->exercicesSuivants()->count() > 0) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Impossible de supprimer un exercice qui a des exercices suivants'
                ], 403);
            }

            $exercice->delete();

            return response()->json([
                'status' => true,
                'msg' => 'Exercice comptable supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de l\'exercice comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clôturer un exercice comptable
     */
    public function cloturer(int $id): JsonResponse
    {
        try {
            $exercice = ExerciceComptable::find($id);

            if (!$exercice) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Exercice comptable introuvable'
                ], 404);
            }

            DB::beginTransaction();

            $exercice->update([
                'statut' => 'cloture',
                'date_cloture' => now(),
                'cloture_par' => auth()->id(),
                'verrouille' => true,
                'date_verrouillage' => now(),
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Exercice comptable clôturé avec succès',
                'data' => $exercice->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la clôture de l\'exercice comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Ouvrir un exercice comptable
     */
    public function ouvrir(int $id): JsonResponse
    {
        try {
            $exercice = ExerciceComptable::find($id);

            if (!$exercice) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Exercice comptable introuvable'
                ], 404);
            }

            DB::beginTransaction();

            $exercice->update([
                'statut' => 'ouvert',
                'date_ouverture' => now(),
                'ouvert_par' => auth()->id(),
            ]);

            DB::commit();

            return response()->json([
                'status' => true,
                'msg' => 'Exercice comptable ouvert avec succès',
                'data' => $exercice->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de l\'ouverture de l\'exercice comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}

