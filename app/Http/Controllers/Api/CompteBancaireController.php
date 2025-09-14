<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompteBancaire;
use App\Models\TypeCompteBancaire;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompteBancaireController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = CompteBancaire::with('typeCompte');

            // Filtres
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
                      ->orWhere('nom_banque', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('type_compte_id')) {
                $query->where('type_compte_id', $request->type_compte_id);
            }

            if ($request->filled('nom_banque')) {
                $query->where('nom_banque', 'LIKE', "%{$request->nom_banque}%");
            }

            $comptes = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'message' => 'Liste des comptes bancaires',
                'data' => $comptes
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des comptes bancaires',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => 'nullable|string|unique:compte_bancaires,code',
                'name' => 'required|string|max:255',
                'type_compte_id' => 'required|exists:type_compte_bancaires,id',
                'nom_banque' => 'required|string|max:255',
                'solde_initial' => 'numeric|min:0',
                'decouvert_autorise' => 'numeric|min:0',
                'status' => 'required|in:actif,inactif'
            ]);

            $compte = CompteBancaire::create($validated);
            $compte->load('typeCompte');

            return response()->json([
                'success' => true,
                'message' => 'Compte bancaire créé avec succès',
                'data' => $compte
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du compte bancaire',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        try {
            $compte = CompteBancaire::with('typeCompte')->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Compte bancaire trouvé',
                'data' => $compte
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Compte bancaire non trouvé',
                'error' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $compte = CompteBancaire::findOrFail($id);

            $validated = $request->validate([
                'code' => [
                    'nullable',
                    'string',
                    Rule::unique('compte_bancaires', 'code')->ignore($compte->id)
                ],
                'name' => 'required|string|max:255',
                'type_compte_id' => 'required|exists:type_compte_bancaires,id',
                'nom_banque' => 'required|string|max:255',
                'solde_initial' => 'numeric|min:0',
                'decouvert_autorise' => 'numeric|min:0',
                'status' => 'required|in:actif,inactif'
            ]);

            $compte->update($validated);
            $compte->load('typeCompte');

            return response()->json([
                'success' => true,
                'message' => 'Compte bancaire mis à jour avec succès',
                'data' => $compte
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du compte bancaire',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $compte = CompteBancaire::findOrFail($id);
            $compte->delete();

            return response()->json([
                'success' => true,
                'message' => 'Compte bancaire supprimé avec succès'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du compte bancaire',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all type_compte_bancaires for dropdown
     */
    public function getTypes(): JsonResponse
    {
        try {
            $types = TypeCompteBancaire::orderBy('name')->get();

            return response()->json([
                'success' => true,
                'message' => 'Liste des types de comptes bancaires',
                'data' => $types
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des types',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
