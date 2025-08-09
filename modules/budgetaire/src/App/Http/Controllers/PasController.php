<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use Asnec\Budgetaire\App\Http\Requests\PasRequest;
use Asnec\Budgetaire\App\Services\PasService;
use Illuminate\Http\JsonResponse;

class PasController extends Controller
{
    protected $pasService;

    public function __construct(PasService $pasService)
    {
        $this->pasService = $pasService;
    }

    public function index(): JsonResponse
    {
        try {
            $pas = $this->pasService->getAllPas();
            return response()->json([
                'status' => 'success',
                'message' => 'Liste des PAS récupérée avec succès',
                'data' => $pas
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des PAS',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $pas = $this->pasService->getPasById($id);
            return response()->json([
                'status' => 'success',
                'message' => 'PAS récupéré avec succès',
                'data' => $pas
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération du PAS',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function create(PasRequest $request): JsonResponse
    {
        try {
            $pas = $this->pasService->createPas($request->validated());
            return response()->json([
                'status' => 'success',
                'message' => 'PAS créé avec succès',
                'data' => $pas
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la création du PAS',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(PasRequest $request, int $id): JsonResponse
    {
        try {
            $pas = $this->pasService->updatePas($request->validated(), $id);
            return response()->json([
                'status' => 'success',
                'message' => 'PAS mis à jour avec succès',
                'data' => $pas
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la mise à jour du PAS',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function delete(int $id): JsonResponse
    {
        try {
            $this->pasService->deletePas($id);
            return response()->json([
                'status' => 'success',
                'message' => 'PAS supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la suppression du PAS',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
