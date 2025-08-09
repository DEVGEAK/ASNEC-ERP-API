<?php

namespace Asnec\Budgetaire\App\Http\Controllers;

use Asnec\Budgetaire\App\Http\Requests\CtgmofRequest;
use Asnec\Budgetaire\App\Interfaces\CtgmofInterface;
use Asnec\Budgetaire\App\Services\CtgmofService;
use Illuminate\Http\JsonResponse;

class CtgmofController extends Controller
{
    protected $ctgmofService;

    public function __construct(CtgmofService $ctgmofService)
    {
        $this->ctgmofService = $ctgmofService;
    }

    public function index(): JsonResponse
    {
        try {
            $ctgmof = $this->ctgmofService->getAllCtgmof();
            return response()->json([
                'status' => 'success',
                'message' => 'Liste des CTGMOF récupérée avec succès',
                'data' => $ctgmof
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération des CTGMOF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $ctgmof = $this->ctgmofService->getCtgmofById($id);
            return response()->json([
                'status' => 'success',
                'message' => 'CTGMOF récupéré avec succès',
                'data' => $ctgmof
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la récupération du CTGMOF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function create(CtgmofRequest $request): JsonResponse
    {
        try {
            $ctgmof = $this->ctgmofService->createCtgmof($request->validated());
            return response()->json([
                'status' => 'success',
                'message' => 'CTGMOF créé avec succès',
                'data' => $ctgmof
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la création du CTGMOF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(CtgmofRequest $request, int $id): JsonResponse
    {
        try {
            $ctgmof = $this->ctgmofService->updateCtgmof($request->validated(), $id);
            return response()->json([
                'status' => 'success',
                'message' => 'CTGMOF mis à jour avec succès',
                'data' => $ctgmof
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la mise à jour du CTGMOF',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function delete(int $id): JsonResponse
    {
        try {
            $this->ctgmofService->deleteCtgmof($id);
            return response()->json([
                'status' => 'success',
                'message' => 'CTGMOF supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de la suppression du CTGMOF',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 