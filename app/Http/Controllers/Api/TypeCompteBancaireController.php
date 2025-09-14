<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TypeCompteBancaire;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TypeCompteBancaireController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = TypeCompteBancaire::query();

            // Filtres
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('actif')) {
                $query->where('actif', $request->boolean('actif'));
            }

            $types = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'message' => 'Liste des types de comptes bancaires',
                'data' => $types
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des types de comptes bancaires',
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
                'code' => 'nullable|string|unique:type_compte_bancaires,code',
                'name' => 'required|string|max:255',
                'actif' => 'boolean'
            ]);

            $type = TypeCompteBancaire::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Type de compte bancaire créé avec succès',
                'data' => $type
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du type de compte bancaire',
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
            $type = TypeCompteBancaire::with('comptes')->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Type de compte bancaire trouvé',
                'data' => $type
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Type de compte bancaire non trouvé',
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
            $type = TypeCompteBancaire::findOrFail($id);

            $validated = $request->validate([
                'code' => [
                    'nullable',
                    'string',
                    Rule::unique('type_compte_bancaires', 'code')->ignore($type->id)
                ],
                'name' => 'required|string|max:255',
                'actif' => 'boolean'
            ]);

            $type->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Type de compte bancaire mis à jour avec succès',
                'data' => $type
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du type de compte bancaire',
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
            $type = TypeCompteBancaire::findOrFail($id);

            // Vérifier s'il y a des comptes bancaires associés
            if ($type->comptes()->count() > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer ce type car il est utilisé par des comptes bancaires'
                ], 422);
            }

            $type->delete();

            return response()->json([
                'success' => true,
                'message' => 'Type de compte bancaire supprimé avec succès'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du type de compte bancaire',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
