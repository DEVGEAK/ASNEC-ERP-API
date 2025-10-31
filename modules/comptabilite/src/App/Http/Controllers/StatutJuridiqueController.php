<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Http\Requests\StoreStatutJuridiqueRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateStatutJuridiqueRequest;
use Asnec\Comptabilite\App\Interfaces\IStatutJuridiqueService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatutJuridiqueController extends Controller
{
    public function __construct(
        protected IStatutJuridiqueService $service
    ) {}

    /**
     * Liste tous les statuts juridiques
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'actif' => $request->input('actif'),
                'sort_by' => $request->input('sort_by', 'libelle'),
                'sort_order' => $request->input('sort_order', 'asc'),
            ];

            $statuts = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Statuts juridiques récupérés avec succès',
                'data' => $statuts
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des statuts juridiques',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un statut juridique spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $statut = $this->service->show($id);

            if (!$statut) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Statut juridique non trouvé'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Statut juridique récupéré avec succès',
                'data' => $statut
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération du statut juridique',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée un nouveau statut juridique
     */
    public function store(StoreStatutJuridiqueRequest $request): JsonResponse
    {
        try {
            $statut = $this->service->store($request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Statut juridique créé avec succès',
                'data' => $statut
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création du statut juridique',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour un statut juridique existant
     */
    public function update(UpdateStatutJuridiqueRequest $request, int $id): JsonResponse
    {
        try {
            $statut = $this->service->update($id, $request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Statut juridique mis à jour avec succès',
                'data' => $statut
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du statut juridique',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime un statut juridique
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut juridique supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du statut juridique',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les statuts actifs
     */
    public function getActifs(): JsonResponse
    {
        try {
            $statuts = $this->service->getActifs();

            return response()->json([
                'status' => true,
                'msg' => 'Statuts juridiques actifs récupérés avec succès',
                'data' => $statuts
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des statuts actifs',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive un statut juridique
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $statut = $this->service->toggleActif($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut modifié avec succès',
                'data' => $statut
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

