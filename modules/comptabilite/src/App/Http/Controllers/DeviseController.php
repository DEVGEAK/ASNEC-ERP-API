<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Http\Requests\StoreDeviseRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateDeviseRequest;
use Asnec\Comptabilite\App\Interfaces\IDeviseService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviseController extends Controller
{
    public function __construct(
        protected IDeviseService $service
    ) {}

    /**
     * Liste toutes les devises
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

            $devises = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Devises récupérées avec succès',
                'data' => $devises
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des devises',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche une devise spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $devise = $this->service->show($id);

            if (!$devise) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Devise non trouvée'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Devise récupérée avec succès',
                'data' => $devise
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération de la devise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée une nouvelle devise
     */
    public function store(StoreDeviseRequest $request): JsonResponse
    {
        try {
            $devise = $this->service->store($request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Devise créée avec succès',
                'data' => $devise
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création de la devise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour une devise existante
     */
    public function update(UpdateDeviseRequest $request, int $id): JsonResponse
    {
        try {
            $devise = $this->service->update($id, $request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Devise mise à jour avec succès',
                'data' => $devise
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour de la devise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime une devise
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Devise supprimée avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression de la devise',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère uniquement les devises actives
     */
    public function getActives(): JsonResponse
    {
        try {
            $devises = $this->service->getActives();

            return response()->json([
                'status' => true,
                'msg' => 'Devises actives récupérées avec succès',
                'data' => $devises
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des devises actives',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active ou désactive une devise
     */
    public function toggleActif(int $id): JsonResponse
    {
        try {
            $devise = $this->service->toggleActif($id);

            return response()->json([
                'status' => true,
                'msg' => 'Statut modifié avec succès',
                'data' => $devise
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

