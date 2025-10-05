<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Requests\StoreProtocoleRequest;
use Asnec\Referentiels\App\Http\Requests\UpdateProtocoleRequest;
use Asnec\Referentiels\App\Interfaces\ProtocoleInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProtocoleController extends ApiResponse
{
    private ProtocoleInterface $protocoleService;

    public function __construct(ProtocoleInterface $protocoleService)
    {
        $this->protocoleService = $protocoleService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $protocoles = $this->protocoleService->getAllProtocoles();
            return $this->sendSuccessResponse('Protocoles récupérés avec succès', $protocoles);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreProtocoleRequest $request): JsonResponse
    {
        try {
            $protocole = $this->protocoleService->createProtocole($request->validated());
            return $this->sendSuccessResponse('Protocole créé avec succès', $protocole);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $protocole = $this->protocoleService->getAllProtocoles($id);
            return $this->sendSuccessResponse('Protocole récupéré avec succès', $protocole);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateProtocoleRequest $request, int $id): JsonResponse
    {
        try {
            $protocole = $this->protocoleService->updateProtocole($request->validated(), $id);
            return $this->sendSuccessResponse('Protocole mis à jour avec succès', $protocole);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->protocoleService->deleteProtocole($id);
            return $this->sendSuccessResponse('Protocole supprimé avec succès');
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
