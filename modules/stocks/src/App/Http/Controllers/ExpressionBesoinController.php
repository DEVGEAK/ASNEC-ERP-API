<?php

namespace Asnec\Stocks\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Stocks\App\Http\Request\StoreExpressionBesoinRequest;
use Asnec\Stocks\App\Http\Request\UpdateExpressionBesoinRequest;
use Asnec\Stocks\App\Models\ExpressionBesoin;
use Asnec\Stocks\App\Services\ExpressionBesoinService;
use Exception;
use Illuminate\Http\Request;

class ExpressionBesoinController extends ApiResponse
{
    protected ExpressionBesoinService $expressionBesoinService;

    public function __construct(ExpressionBesoinService $expressionBesoinService)
    {
        $this->expressionBesoinService = $expressionBesoinService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only([
                'statut', 'priorite', 'demandeur_id', 'departement_id', 'type_expression',
                'date_emission_debut', 'date_emission_fin', 'date_besoin_debut', 'date_besoin_fin', 'search'
            ]);
            $expressionBesoins = $this->expressionBesoinService->filterExpressionBesoins($filters);
            return $this->sendSuccessResponse("Liste des expressions de besoin", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoin = $this->expressionBesoinService->getAllExpressionBesoins($id);
            return $this->sendSuccessResponse("Expression de besoin trouvée", $expressionBesoin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function store(StoreExpressionBesoinRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoin = $this->expressionBesoinService->createExpressionBesoin($request->validated());
            return $this->sendSuccessResponse("Expression de besoin créée", $expressionBesoin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function update(UpdateExpressionBesoinRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoin = $this->expressionBesoinService->updateExpressionBesoin($request->validated(), $id);
            return $this->sendSuccessResponse("Expression de besoin modifiée", $expressionBesoin);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $this->expressionBesoinService->deleteExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin supprimée", null);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getExpressionBesoinsByStatut($statut);
            return $this->sendSuccessResponse("Expressions de besoin par statut", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByPriorite($priorite): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getExpressionBesoinsByPriorite($priorite);
            return $this->sendSuccessResponse("Expressions de besoin par priorité", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByDemandeur($demandeurId): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getExpressionBesoinsByDemandeur($demandeurId);
            return $this->sendSuccessResponse("Expressions de besoin par demandeur", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByDepartement($departementId): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getExpressionBesoinsByDepartement($departementId);
            return $this->sendSuccessResponse("Expressions de besoin par département", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getByType($type): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getExpressionBesoinsByType($type);
            return $this->sendSuccessResponse("Expressions de besoin par type", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getBrouillons(): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getBrouillonExpressionBesoins();
            return $this->sendSuccessResponse("Expressions de besoin en brouillon", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getValidated(): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getValidatedExpressionBesoins();
            return $this->sendSuccessResponse("Expressions de besoin validées", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getApproved(): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->getApprovedExpressionBesoins();
            return $this->sendSuccessResponse("Expressions de besoin approuvées", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function validate($id): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoin = $this->expressionBesoinService->validateExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin validée", $expressionBesoin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function reject(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'motif_rejet' => 'required|string|max:1000',
            ]);

            $expressionBesoin = $this->expressionBesoinService->rejectExpressionBesoin($id, $validatedData['motif_rejet']);
            return $this->sendSuccessResponse("Expression de besoin rejetée", $expressionBesoin);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => false,
                'msg' => 'Erreur de validation',
                'errors' => $e->errors(),
                'data' => []
            ], 422);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
