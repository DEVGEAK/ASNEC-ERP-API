<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TypePrestationComptable;
use Asnec\Budget\App\Models\PlanComptable;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TypePrestationComptableController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $query = TypePrestationComptable::with(['compteVente', 'compteAchat', 'compteStock']);

            // Filtres
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%");
                });
            }

            if ($request->filled('nature')) {
                $query->where('nature', $request->nature);
            }

            if ($request->filled('tva')) {
                $query->where('tva', $request->boolean('tva'));
            }

            $types = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'message' => 'Liste des types de prestations comptables',
                'data' => $types
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des types de prestations comptables',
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
                'code' => 'nullable|string|unique:types_prestations_comptables,code',
                'name' => 'required|string|max:255',
                'nature' => 'required|in:SERVICE,ARTICLE',
                'compte_vente_id' => 'nullable|exists:plan_comptable,id',
                'compte_achat_id' => 'nullable|exists:plan_comptable,id',
                'compte_stock_id' => 'nullable|exists:plan_comptable,id',
                'tva' => 'boolean'
            ]);

            $type = TypePrestationComptable::create($validated);
            $type->load(['compteVente', 'compteAchat', 'compteStock']);

            return response()->json([
                'success' => true,
                'message' => 'Type de prestation comptable créé avec succès',
                'data' => $type
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du type de prestation comptable',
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
            $type = TypePrestationComptable::with(['compteVente', 'compteAchat', 'compteStock'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Type de prestation comptable trouvé',
                'data' => $type
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Type de prestation comptable non trouvé',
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
            $type = TypePrestationComptable::findOrFail($id);

            $validated = $request->validate([
                'code' => [
                    'nullable',
                    'string',
                    Rule::unique('types_prestations_comptables', 'code')->ignore($type->id)
                ],
                'name' => 'required|string|max:255',
                'nature' => 'required|in:SERVICE,ARTICLE',
                'compte_vente_id' => 'nullable|exists:plan_comptable,id',
                'compte_achat_id' => 'nullable|exists:plan_comptable,id',
                'compte_stock_id' => 'nullable|exists:plan_comptable,id',
                'tva' => 'boolean'
            ]);

            $type->update($validated);
            $type->load(['compteVente', 'compteAchat', 'compteStock']);

            return response()->json([
                'success' => true,
                'message' => 'Type de prestation comptable mis à jour avec succès',
                'data' => $type
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour du type de prestation comptable',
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
            $type = TypePrestationComptable::findOrFail($id);
            $type->delete();

            return response()->json([
                'success' => true,
                'message' => 'Type de prestation comptable supprimé avec succès'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du type de prestation comptable',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all plan comptables for dropdowns
     */
    public function getPlanComptables(): JsonResponse
    {
        try {
            $plans = PlanComptable::orderBy('code')->get();

            return response()->json([
                'success' => true,
                'message' => 'Liste des plans comptables',
                'data' => $plans
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des plans comptables',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
