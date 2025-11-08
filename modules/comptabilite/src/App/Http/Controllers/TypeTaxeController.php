<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Http\Requests\StoreTypeTaxeRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateTypeTaxeRequest;
use Asnec\Comptabilite\App\Interfaces\ITypeTaxeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TypeTaxeController extends Controller
{
    public function __construct(
        protected ITypeTaxeService $service
    ) {}

    /**
     * Liste tous les types de taxes
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'actif' => $request->input('actif'),
                'sort_by' => $request->input('sort_by', 'name'),
                'sort_order' => $request->input('sort_order', 'asc'),
            ];

            $typeTaxes = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Types de taxes récupérés avec succès',
                'data' => $typeTaxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des types de taxes',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un type de taxe spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $typeTaxe = $this->service->show($id);

            if (!$typeTaxe) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Type de taxe non trouvé'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Type de taxe récupéré avec succès',
                'data' => $typeTaxe
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération du type de taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée un nouveau type de taxe
     */
    public function store(StoreTypeTaxeRequest $request): JsonResponse
    {
        try {
            $typeTaxe = $this->service->store($request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Type de taxe créé avec succès',
                'data' => $typeTaxe
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création du type de taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour un type de taxe existant
     */
    public function update(UpdateTypeTaxeRequest $request, int $id): JsonResponse
    {
        try {
            $typeTaxe = $this->service->update($id, $request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Type de taxe mis à jour avec succès',
                'data' => $typeTaxe
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du type de taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime un type de taxe
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Type de taxe supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du type de taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les types actifs
     */
    public function getActifs(): JsonResponse
    {
        try {
            $typeTaxes = $this->service->getActifs();

            return response()->json([
                'status' => true,
                'msg' => 'Types de taxes actifs récupérés avec succès',
                'data' => $typeTaxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des types actifs',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive un type de taxe
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $typeTaxe = $this->service->toggleActif($id);

            return response()->json([
                'status' => true,
                'msg' => 'Type de taxe modifié avec succès',
                'data' => $typeTaxe
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la modification du type de taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}

