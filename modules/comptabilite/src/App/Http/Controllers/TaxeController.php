<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Http\Requests\StoreTaxeRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateTaxeRequest;
use Asnec\Comptabilite\App\Interfaces\ITaxeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxeController extends Controller
{
    public function __construct(
        protected ITaxeService $service
    ) {}

    /**
     * Liste toutes les taxes
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'entreprise_id' => $request->input('entreprise_id'),
                'type_taxe_id' => $request->input('type_taxe_id'),
                'search' => $request->input('search'),
                'statut' => $request->input('statut'),
                'periodicite' => $request->input('periodicite'),
                'sort_by' => $request->input('sort_by', 'nom_taxe'),
                'sort_order' => $request->input('sort_order', 'asc'),
            ];

            $taxes = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Taxes récupérées avec succès',
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des taxes',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une taxe spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $taxe = $this->service->show($id);

            if (!$taxe) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Taxe non trouvée'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Taxe récupérée avec succès',
                'data' => $taxe
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de la taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée une nouvelle taxe
     */
    public function store(StoreTaxeRequest $request): JsonResponse
    {
        try {
            $taxe = $this->service->store($request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Taxe créée avec succès',
                'data' => $taxe
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création de la taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour une taxe existante
     */
    public function update(UpdateTaxeRequest $request, int $id): JsonResponse
    {
        try {
            $taxe = $this->service->update($id, $request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Taxe mise à jour avec succès',
                'data' => $taxe
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de la taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime une taxe
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Taxe supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de la taxe',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les taxes actives
     */
    public function getActifs(): JsonResponse
    {
        try {
            $taxes = $this->service->getActifs();

            return response()->json([
                'status' => true,
                'msg' => 'Taxes actives récupérées avec succès',
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des taxes actives',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taxes par entreprise
     */
    public function byEntreprise(int $entrepriseId): JsonResponse
    {
        try {
            $taxes = $this->service->byEntreprise($entrepriseId);

            return response()->json([
                'status' => true,
                'msg' => 'Taxes de l\'entreprise récupérées avec succès',
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des taxes de l\'entreprise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les taxes par type de taxe
     */
    public function byTypeTaxe(int $typeTaxeId): JsonResponse
    {
        try {
            $taxes = $this->service->byTypeTaxe($typeTaxeId);

            return response()->json([
                'status' => true,
                'msg' => 'Taxes du type récupérées avec succès',
                'data' => $taxes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des taxes du type',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive une taxe
     */
    public function toggleStatut(int $id): JsonResponse
    {
        try {
            $taxe = $this->service->toggleStatut($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut de la taxe modifié avec succès',
                'data' => $taxe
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

