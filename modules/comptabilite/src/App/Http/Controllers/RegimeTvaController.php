<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\IRegimeTvaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class RegimeTvaController extends Controller
{
    protected IRegimeTvaService $regimeService;

    public function __construct(IRegimeTvaService $regimeService)
    {
        $this->regimeService = $regimeService;
    }

    /**
     * Liste tous les régimes TVA
     */
    public function index(): JsonResponse
    {
        try {
            $regimes = $this->regimeService->all();
            return response()->json([
                'status' => true,
                'data' => $regimes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un régime TVA spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $regime = $this->regimeService->find($id);
            return response()->json([
                'status' => true,
                'data' => $regime
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Crée un nouveau régime TVA
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'code_regime' => 'required|string|max:20|unique:regimes_tva,code_regime',
                'libelle' => 'required|string|max:100',
                'periodicite_declaration' => 'required|in:mensuelle,trimestrielle,annuelle',
                'seuil_ca_minimum' => 'nullable|numeric|min:0',
                'seuil_ca_maximum' => 'nullable|numeric|min:0',
                'actif' => 'boolean',
                'description' => 'nullable|string'
            ]);

            $regime = $this->regimeService->create($validated);

            return response()->json([
                'status' => true,
                'data' => $regime,
                'msg' => 'Régime TVA créé avec succès'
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
     * Met à jour un régime TVA
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'code_regime' => 'sometimes|string|max:20',
                'libelle' => 'sometimes|string|max:100',
                'periodicite_declaration' => 'sometimes|in:mensuelle,trimestrielle,annuelle',
                'seuil_ca_minimum' => 'nullable|numeric|min:0',
                'seuil_ca_maximum' => 'nullable|numeric|min:0',
                'actif' => 'boolean',
                'description' => 'nullable|string'
            ]);

            $regime = $this->regimeService->update($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $regime,
                'msg' => 'Régime TVA mis à jour avec succès'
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
     * Supprime un régime TVA
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->regimeService->delete($id);
            return response()->json([
                'status' => true,
                'msg' => 'Régime TVA supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les régimes actifs
     */
    public function actifs(): JsonResponse
    {
        try {
            $regimes = $this->regimeService->getActifs();
            return response()->json([
                'status' => true,
                'data' => $regimes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère un régime par code
     */
    public function byCode($code): JsonResponse
    {
        try {
            $regime = $this->regimeService->getByCode($code);
            return response()->json([
                'status' => true,
                'data' => $regime
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active/Désactive un régime
     */
    public function toggleActif($id): JsonResponse
    {
        try {
            $regime = $this->regimeService->toggleActif($id);
            return response()->json([
                'status' => true,
                'data' => $regime,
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
