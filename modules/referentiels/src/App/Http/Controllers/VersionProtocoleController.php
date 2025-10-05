<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreVersionProtocoleRequest;
use Asnec\Referentiels\App\Http\Request\UpdateVersionProtocoleRequest;
use Asnec\Referentiels\App\Interfaces\VersionProtocoleInterface;
use Illuminate\Http\JsonResponse;
use Exception;

class VersionProtocoleController extends ApiResponse
{
    private VersionProtocoleInterface $versionProtocoleService;

    public function __construct(VersionProtocoleInterface $versionProtocoleService)
    {
        $this->versionProtocoleService = $versionProtocoleService;
    }

    public function index(): JsonResponse
    {
        try {
            $versionsProtocole = $this->versionProtocoleService->getAllVersionsProtocole();
            return response()->json(['data' => $versionsProtocole], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $versionProtocole = $this->versionProtocoleService->getAllVersionsProtocole($id);
            return response()->json(['data' => $versionProtocole], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    public function store(StoreVersionProtocoleRequest $request): JsonResponse
    {
        try {
            $versionProtocole = $this->versionProtocoleService->createVersionProtocole($request->validated());
            return response()->json(['data' => $versionProtocole], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateVersionProtocoleRequest $request, int $id): JsonResponse
    {
        try {
            $versionProtocole = $this->versionProtocoleService->updateVersionProtocole($request->validated(), $id);
            return response()->json(['data' => $versionProtocole], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->versionProtocoleService->deleteVersionProtocole($id);
            return response()->json(['message' => 'Version protocole supprimée avec succès'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
