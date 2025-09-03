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
                'statut', 'etat', 'statut_archivage', 'priorite', 'module', 'departement_id',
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

    public function filterByStatut($statut): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->filterByStatut($statut);
            return $this->sendSuccessResponse("Expressions de besoin par statut", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByEtat($etat): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->filterByEtat($etat);
            return $this->sendSuccessResponse("Expressions de besoin par état", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByStatutArchivage($statutArchivage): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->filterByStatutArchivage($statutArchivage);
            return $this->sendSuccessResponse("Expressions de besoin par statut archivage", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByPriorite($priorite): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->filterByPriorite($priorite);
            return $this->sendSuccessResponse("Expressions de besoin par priorité", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function filterByModule($module): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoins = $this->expressionBesoinService->filterByModule($module);
            return $this->sendSuccessResponse("Expressions de besoin par module", $expressionBesoins);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function valider(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'text_validation' => 'nullable|string|max:1000',
            ]);

            $expressionBesoin = $this->expressionBesoinService->validerExpressionBesoin($id, $validatedData['text_validation'] ?? null);
            return $this->sendSuccessResponse("Expression de besoin validée", $expressionBesoin);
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

    public function viser(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'text_visa' => 'nullable|string|max:1000',
            ]);

            $expressionBesoin = $this->expressionBesoinService->viserExpressionBesoin($id, $validatedData['text_visa'] ?? null);
            return $this->sendSuccessResponse("Expression de besoin visée", $expressionBesoin);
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

    public function rejeter(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'motif_rejet' => 'required|string|max:1000',
            ]);

            $expressionBesoin = $this->expressionBesoinService->rejeterExpressionBesoin($id, $validatedData['motif_rejet']);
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

    public function traiter($id): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoin = $this->expressionBesoinService->traiterExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin traitée", $expressionBesoin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function annuler(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $validatedData = $request->validate([
                'text_annulation' => 'nullable|string|max:1000',
            ]);

            $expressionBesoin = $this->expressionBesoinService->annulerExpressionBesoin($id, $validatedData['text_annulation'] ?? null);
            return $this->sendSuccessResponse("Expression de besoin annulée", $expressionBesoin);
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

    public function archiver($id): \Illuminate\Http\JsonResponse
    {
        try {
            $expressionBesoin = $this->expressionBesoinService->archiverExpressionBesoin($id);
            return $this->sendSuccessResponse("Expression de besoin archivée", $expressionBesoin);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
