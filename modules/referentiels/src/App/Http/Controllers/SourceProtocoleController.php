<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreSourceProtocoleRequest;
use Asnec\Referentiels\App\Http\Request\UpdateSourceProtocoleRequest;
use Asnec\Referentiels\App\Interfaces\SourceProtocoleInterface;
use Illuminate\Http\JsonResponse;
use Exception;

class SourceProtocoleController extends ApiResponse
{
    private SourceProtocoleInterface $sourceProtocoleService;

    public function __construct(SourceProtocoleInterface $sourceProtocoleService)
    {
        $this->sourceProtocoleService = $sourceProtocoleService;
    }

    public function index(): JsonResponse
    {
        try {
            $sourcesProtocole = $this->sourceProtocoleService->getAllSourcesProtocole();
            return response()->json(['data' => $sourcesProtocole], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $sourceProtocole = $this->sourceProtocoleService->getAllSourcesProtocole($id);
            return response()->json(['data' => $sourceProtocole], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function store(StoreSourceProtocoleRequest $request): JsonResponse
    {
        try {
            $sourceProtocole = $this->sourceProtocoleService->createSourceProtocole($request->validated());
            return response()->json(['data' => $sourceProtocole], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateSourceProtocoleRequest $request, int $id): JsonResponse
    {
        try {
            $sourceProtocole = $this->sourceProtocoleService->updateSourceProtocole($request->validated(), $id);
            return response()->json(['data' => $sourceProtocole], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->sourceProtocoleService->deleteSourceProtocole($id);
            return response()->json(['message' => 'Source protocole supprimée avec succès'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
