<?php

namespace Asnec\Agenda\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Agenda\App\Interfaces\IRappelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RappelController extends ApiResponse
{
    protected $rappelService;

    public function __construct(IRappelService $rappelService)
    {
        $this->rappelService = $rappelService;
    }

    /**
     * Liste des rappels d'un événement
     */
    public function index($evenementId): JsonResponse
    {
        try {
            $rappels = $this->rappelService->getRappelsByEvenement($evenementId);
            return $this->sendSuccessResponse("Liste des rappels", $rappels, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Créer un rappel
     */
    public function store(Request $request, $evenementId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'required|in:email,notification,sms',
                'minutes_avant' => 'required|integer|min:0',
                'destinataires' => 'required|array',
                'message' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Validation échouée", $validator->errors(), 422);
            }

            $rappel = $this->rappelService->createRappel($evenementId, $request->all());

            return $this->sendSuccessResponse("Rappel créé", $rappel, 201);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Mettre à jour un rappel
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'type' => 'sometimes|in:email,notification,sms',
                'minutes_avant' => 'sometimes|integer|min:0',
                'destinataires' => 'sometimes|array',
                'message' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse("Validation échouée", $validator->errors(), 422);
            }

            $rappel = $this->rappelService->updateRappel($id, $request->all());

            return $this->sendSuccessResponse("Rappel mis à jour", $rappel, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Supprimer un rappel
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->rappelService->deleteRappel($id);
            return $this->sendSuccessResponse("Rappel supprimé", ['id' => $id], 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

