<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\MandatRequest;
use Asnec\Depenses\App\Services\MandatService;
use Illuminate\Http\JsonResponse;

class MandatController extends ApiResponse
{
    protected $mandatService;

    public function __construct(MandatService $mandatService)
    {
        $this->mandatService = $mandatService;
    }

    public function index(): JsonResponse
    {
        try {
            $mandats = $this->mandatService->getAllMandats();
            return $this->sendSuccessResponse("Liste des mandats", $mandats);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getMandatsByDepartmentId(): JsonResponse
    {
        try {
            $mandats = $this->mandatService->getAllMandatsByDepartmentId();
            return $this->sendSuccessResponse("Liste des mandats", $mandats);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getMandatsReceive(): JsonResponse
    {
        try {
            $mandats = $this->mandatService->getAllMandatsReceive();
            return $this->sendSuccessResponse("Liste des mandats reçus", $mandats);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(MandatRequest $request): JsonResponse
    {
        try {
            $mandat = $this->mandatService->createMandat($request->validated());
            return $this->sendSuccessResponse("Mandat créé avec succès", $mandat);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show(mixed $id): JsonResponse
    {
        try {
            $id = (int) $id;
            $mandat = $this->mandatService->getMandatById($id);
            return $this->sendSuccessResponse("Mandat récupéré avec succès", $mandat);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(MandatRequest $request, int $id): JsonResponse
    {
        try {
            $mandat = $this->mandatService->updateMandat($request->validated(), $id);
            return $this->sendSuccessResponse("Mandat mis à jour avec succès", $mandat);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->mandatService->deleteMandat($id);
            return $this->sendSuccessResponse("Mandat supprimé avec succès");
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(int $id): JsonResponse
    {
        try {
            $mandat = $this->mandatService->validerMandat($id);
            return $this->sendSuccessResponse("Mandat validé avec succès", $mandat);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function rejeter(int $id): JsonResponse
    {
        try {
            $mandat = $this->mandatService->rejeterMandat($id);
            return $this->sendSuccessResponse("Mandat rejeté avec succès", $mandat);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function traitementDepense(int $id): JsonResponse
    {
        try {
            $request = request();
            
            // Validation des données - uniquement action et observations
            $validated = $request->validate([
                'action' => ['required', 'string', function ($attribute, $value, $fail) {
                    if (!in_array($value, ['rejeter', 'instance_paiement'])) {
                        $fail('L\'action doit être soit "rejeter" soit "instance_paiement".');
                    }
                }],
                'observations' => 'nullable|string|max:1000'
            ]);

            // Appel du service avec l'ID de l'URL
            $mandat = $this->mandatService->traitementMandatDepense(
                $id, // ID vient de l'URL
                $validated['action'],
                $validated['observations'] ?? null
            );

            // Message dynamique basé sur l'action
            $message = match($validated['action']) {
                'rejeter' => "Le mandat #{$id} a été rejeté avec succès",
                'instance_paiement' => "Le mandat #{$id} a été mis en instance de paiement avec succès",
                default => "Le mandat #{$id} a été traité avec succès"
            };

            return $this->sendSuccessResponse($message, $mandat);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->sendErrorResponse("Le mandat #{$id} n'a pas été trouvé", 404);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 