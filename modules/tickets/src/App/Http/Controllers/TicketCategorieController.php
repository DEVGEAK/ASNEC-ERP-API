<?php

namespace Asnec\Tickets\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Tickets\App\Http\Requests\StoreCategorieRequest;
use Asnec\Tickets\App\Http\Resources\TicketCategorieResource;
use Asnec\Tickets\App\Interfaces\ITicketCategorieService;
use Illuminate\Http\JsonResponse;

class TicketCategorieController extends ApiResponse
{
    public function __construct(protected ITicketCategorieService $categorieService) {}

    public function index(): JsonResponse
    {
        try {
            $categories = $this->categorieService->lister();

            return $this->sendSuccessResponse('Catégories.', TicketCategorieResource::collection($categories));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreCategorieRequest $request): JsonResponse
    {
        try {
            $categorie = $this->categorieService->creer($request->validated());

            return $this->sendSuccessResponse('Catégorie créée.', new TicketCategorieResource($categorie), 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(StoreCategorieRequest $request, int $id): JsonResponse
    {
        try {
            $categorie = $this->categorieService->modifier($id, $request->validated());

            return $this->sendSuccessResponse('Catégorie mise à jour.', new TicketCategorieResource($categorie));
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->categorieService->supprimer($id);

            return $this->sendSuccessResponse('Catégorie supprimée.');
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
