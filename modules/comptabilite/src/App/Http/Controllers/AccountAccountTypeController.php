<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use Asnec\Comptabilite\App\Http\Requests\StoreAccountAccountTypeRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateAccountAccountTypeRequest;
use Asnec\Comptabilite\App\Interfaces\IAccountAccountTypeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountAccountTypeController extends Controller
{
    public function __construct(
        protected IAccountAccountTypeService $service
    ) {}

    /**
     * Liste tous les types de comptes
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->input('search'),
                'type' => $request->input('type'),
                'internal_group' => $request->input('internal_group'),
                'sort_by' => $request->input('sort_by', 'name'),
                'sort_order' => $request->input('sort_order', 'asc'),
            ];

            $accountTypes = $this->service->all($filters);

            return response()->json([
                'status' => true,
                'msg' => 'Types de comptes récupérés avec succès',
                'data' => $accountTypes
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération des types de comptes',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affiche un type de compte spécifique
     */
    public function show(int $id): JsonResponse
    {
        try {
            $accountType = $this->service->show($id);

            if (!$accountType) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Type de compte non trouvé'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'msg' => 'Type de compte récupéré avec succès',
                'data' => $accountType
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la récupération du type de compte',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crée un nouveau type de compte
     */
    public function store(StoreAccountAccountTypeRequest $request): JsonResponse
    {
        try {
            $accountType = $this->service->store($request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Type de compte créé avec succès',
                'data' => $accountType
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la création du type de compte',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Met à jour un type de compte existant
     */
    public function update(UpdateAccountAccountTypeRequest $request, int $id): JsonResponse
    {
        try {
            $accountType = $this->service->update($id, $request->validated());

            return response()->json([
                'status' => true,
                'msg' => 'Type de compte mis à jour avec succès',
                'data' => $accountType
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la mise à jour du type de compte',
                'data' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprime un type de compte
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $this->service->destroy($id);

            return response()->json([
                'status' => true,
                'msg' => 'Type de compte supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur lors de la suppression du type de compte',
                'data' => $e->getMessage()
            ], 500);
        }
    }
}

