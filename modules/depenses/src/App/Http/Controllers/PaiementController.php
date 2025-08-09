<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Asnec\Depenses\App\Http\Requests\PaiementRequest;
use Asnec\Depenses\App\Services\PaiementService;
use Illuminate\Http\JsonResponse;

class PaiementController extends Controller
{
    protected $paiementService;

    public function __construct(PaiementService $paiementService)
    {
        $this->paiementService = $paiementService;
    }

    public function index(): JsonResponse
    {
        $paiements = $this->paiementService->getAllPaiements();
        return response()->json(['success' => true, 'data' => $paiements]);
    }

    public function show(int $id): JsonResponse
    {
        $paiement = $this->paiementService->getPaiementById($id);
        return response()->json(['success' => true, 'data' => $paiement]);
    }

    public function store(PaiementRequest $request): JsonResponse
    {
        $paiement = $this->paiementService->createPaiement($request->validated());
        return response()->json(['success' => true, 'message' => 'Paiement créé avec succès', 'data' => $paiement], 201);
    }

    public function update(PaiementRequest $request, int $id): JsonResponse
    {
        $paiement = $this->paiementService->updatePaiement($request->validated(), $id);
        return response()->json(['success' => true, 'message' => 'Paiement mis à jour avec succès', 'data' => $paiement]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->paiementService->deletePaiement($id);
        return response()->json(['success' => true, 'message' => 'Paiement supprimé avec succès']);
    }
} 