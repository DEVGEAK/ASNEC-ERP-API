<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Interfaces\IBanqueService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BanqueController extends Controller
{
    public function __construct(
        protected IBanqueService $service
    ) {}

    /**
     * Liste toutes les banques
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'est_active' => $request->input('est_active'),
                'pays_id' => $request->input('pays_id'),
                'sort_by' => $request->input('sort_by', 'ordre_affichage'),
                'sort_order' => $request->input('sort_order', 'asc'),
            ];

            $banques = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Banques récupérées avec succès',
                'data' => $banques
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des banques',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une banque spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $banque = $this->service->show($id);

            if (!$banque) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Banque non trouvée'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Banque récupérée avec succès',
                'data' => $banque
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de la banque',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée une nouvelle banque
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_banque' => 'required|string|max:150',
                'code_banque' => 'nullable|string|max:10|unique:banques,code_banque',
                'sigle' => 'nullable|string|max:20',
                'code_swift' => 'nullable|string|max:11',
                'code_banque_centrale' => 'nullable|string|max:10',
                'pays_id' => 'required|exists:pays,id',
                'adresse' => 'nullable|string',
                'telephone' => 'nullable|string|max:20',
                'site_web' => 'nullable|string|max:150|url',
                'logo' => 'nullable|string|max:255',
                'est_active' => 'boolean',
                'ordre_affichage' => 'nullable|integer|min:0',
            ]);

            $banque = $this->service->store($validated);

            return response()->json([
                'status' => true,
                'msg' => 'Banque créée avec succès',
                'data' => $banque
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
                'msg' => 'Erreur lors de la création de la banque',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour une banque existante
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nom_banque' => 'sometimes|required|string|max:150',
                'code_banque' => 'sometimes|nullable|string|max:10|unique:banques,code_banque,' . $id,
                'sigle' => 'nullable|string|max:20',
                'code_swift' => 'nullable|string|max:11',
                'code_banque_centrale' => 'nullable|string|max:10',
                'pays_id' => 'sometimes|exists:pays,id',
                'adresse' => 'nullable|string',
                'telephone' => 'nullable|string|max:20',
                'site_web' => 'nullable|string|max:150|url',
                'logo' => 'nullable|string|max:255',
                'est_active' => 'boolean',
                'ordre_affichage' => 'nullable|integer|min:0',
            ]);

            $banque = $this->service->update($id, $validated);

            return response()->json([
                'status' => true,
                'msg' => 'Banque mise à jour avec succès',
                'data' => $banque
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
                'msg' => 'Erreur lors de la mise à jour de la banque',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime une banque
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Banque supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de la banque',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les banques actives
     */
    public function getActives(): JsonResponse
    {
        try {
            $banques = $this->service->getActives();

            return response()->json([
                'status' => true,
                'msg' => 'Banques actives récupérées avec succès',
                'data' => $banques
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des banques actives',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive une banque
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $banque = $this->service->toggleActif($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut modifié avec succès',
                'data' => $banque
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
