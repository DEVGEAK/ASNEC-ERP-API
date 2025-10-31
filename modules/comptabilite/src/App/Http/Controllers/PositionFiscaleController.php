<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\IPositionFiscaleService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;

class PositionFiscaleController extends Controller
{
    protected IPositionFiscaleService $positionService;

    public function __construct(IPositionFiscaleService $positionService)
    {
        $this->positionService = $positionService;
    }

    /**
     * Liste toutes les positions fiscales
     */
    public function index(): JsonResponse
    {
        try {
            $positions = $this->positionService->all();
            return response()->json([
                'status' => true,
                'data' => $positions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une position fiscale spécifique
     */
    public function show($id): JsonResponse
    {
        try {
            $position = $this->positionService->find($id);
            return response()->json([
                'status' => true,
                'data' => $position
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Crée une nouvelle position fiscale
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'entreprise_id' => 'required|exists:entreprises,id',
                'code_position' => 'nullable|string|max:20', // Optionnel, généré automatiquement
                'libelle' => 'required|string|max:100',
                'type_position' => 'required|in:nationale,export,cemac,import,intracommunautaire',
                'taux_tva_defaut_id' => 'nullable|exists:taux_tva,id',
                'pays_concernes' => 'nullable|array',
                'regle_calcul_tva' => 'nullable|string',
                'actif' => 'boolean',
                'description' => 'nullable|string'
            ]);
            
            // Accepter aussi 'code' comme alias de 'code_position'
            if ($request->has('code') && !empty($request->input('code'))) {
                $validated['code_position'] = $request->input('code');
            }
            
            // Si code_position est vide ou null, il sera généré automatiquement dans le service

            $position = $this->positionService->create($validated);

            return response()->json([
                'status' => true,
                'data' => $position,
                'msg' => 'Position fiscale créée avec succès'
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
     * Met à jour une position fiscale
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'code_position' => 'sometimes|string|max:20',
                'libelle' => 'sometimes|string|max:100',
                'type_position' => 'sometimes|in:nationale,export,cemac,import,intracommunautaire',
                'taux_tva_defaut_id' => 'nullable|exists:taux_tva,id',
                'pays_concernes' => 'nullable|array',
                'regle_calcul_tva' => 'nullable|string',
                'actif' => 'boolean',
                'description' => 'nullable|string'
            ]);
            
            // Accepter aussi 'code' comme alias de 'code_position'
            if ($request->has('code') && !$request->has('code_position')) {
                $validated['code_position'] = $request->input('code');
            }
            
            // S'assurer que type_position n'est pas vide si présent
            if (isset($validated['type_position']) && empty($validated['type_position'])) {
                unset($validated['type_position']);
            }

            $position = $this->positionService->update($id, $validated);

            return response()->json([
                'status' => true,
                'data' => $position,
                'msg' => 'Position fiscale mise à jour avec succès'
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
     * Supprime une position fiscale
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->positionService->delete($id);
            return response()->json([
                'status' => true,
                'msg' => 'Position fiscale supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les positions actives
     */
    public function actives(): JsonResponse
    {
        try {
            $positions = $this->positionService->getActives();
            return response()->json([
                'status' => true,
                'data' => $positions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les positions par entreprise
     */
    public function byEntreprise($entrepriseId): JsonResponse
    {
        try {
            $positions = $this->positionService->getByEntreprise($entrepriseId);
            return response()->json([
                'status' => true,
                'data' => $positions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les positions par type
     */
    public function byType($type): JsonResponse
    {
        try {
            $positions = $this->positionService->getByType($type);
            return response()->json([
                'status' => true,
                'data' => $positions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active/Désactive une position
     */
    public function toggleActif($id): JsonResponse
    {
        try {
            $position = $this->positionService->toggleActif($id);
            return response()->json([
                'status' => true,
                'data' => $position,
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
