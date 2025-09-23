<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreTypeTicketRequest;
use Asnec\Referentiels\App\Http\Request\UpdateTypeTicketRequest;
use Asnec\Referentiels\App\Services\TypeTicketService;
use Exception;

class TypeTicketController extends ApiResponse
{
    protected TypeTicketService $typeTicketService;

    public function __construct(TypeTicketService $typeTicketService)
    {
        $this->typeTicketService = $typeTicketService;
    }

    public function getAllTypeTickets(): \Illuminate\Http\JsonResponse
    {
        try {
            $typeTickets = $this->typeTicketService->getAllTypeTickets();
            return $this->sendSuccessResponse("Liste des types de tickets", $typeTickets);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getTypeTicketById($id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeTicket = $this->typeTicketService->getTypeTicketById($id);
            return $this->sendSuccessResponse("Type de ticket trouvé", $typeTicket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createTypeTicket(StoreTypeTicketRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $typeTicket = $this->typeTicketService->createTypeTicket($request->validated());
            return $this->sendSuccessResponse("Type de ticket créé", $typeTicket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateTypeTicket(UpdateTypeTicketRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $typeTicket = $this->typeTicketService->updateTypeTicket($request->validated(), $id);
            return $this->sendSuccessResponse("Type de ticket modifié", $typeTicket);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteTypeTicket($id): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->typeTicketService->deleteTypeTicket($id);
            return $this->sendSuccessResponse("Type de ticket supprimé", $result);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}