<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Http\Request\StoreInscriptionRequest;
use Asnec\Etablissement\App\Http\Request\UpdateInscriptionRequest;
use Asnec\Etablissement\App\Services\InscriptionService;
use Exception;
use Illuminate\Http\Request;

class InscriptionController extends ApiResponse
{
    protected InscriptionService $inscriptionService;

    public function __construct(InscriptionService $inscriptionService)
    {
        $this->inscriptionService = $inscriptionService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $inscriptions = $this->inscriptionService->getAllInscriptions();
            return $this->sendSuccessResponse("Liste des inscriptions", $inscriptions);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inscription = $this->inscriptionService->showInscription($id);
            return $this->sendSuccessResponse("Inscription trouvée", $inscription);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreInscriptionRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $inscription = $this->inscriptionService->createInscription($request->validated());
            return $this->sendSuccessResponse("Inscription créée", $inscription);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateInscriptionRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $inscription = $this->inscriptionService->updateInscription($request->validated(), $id);
            return $this->sendSuccessResponse("Inscription modifiée", $inscription);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $inscription = $this->inscriptionService->showInscription($id);
            $inscription->delete();
            return $this->sendSuccessResponse("Inscription supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

