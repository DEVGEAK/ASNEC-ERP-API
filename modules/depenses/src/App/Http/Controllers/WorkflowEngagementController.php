<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\ShareDocumentRequest;
use Asnec\Depenses\App\Services\WorkflowEngagementService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Log;

class WorkflowEngagementController extends ApiResponse
{
    use AuthorizesRequests, ValidatesRequests;

    protected $workflowService;

    public function __construct(WorkflowEngagementService $workflowService)
    {
        $this->workflowService = $workflowService;
    }

    /**
     * Transfert de l'expression de besoin vers la Direction Générale
     */
    public function transfertExpressionDG(ShareDocumentRequest $request): JsonResponse
    {
        try {

            $workflowDocument = $this->workflowService->transfertExpressionDG($request->validated());
            
            if (!$workflowDocument) {
                return $this->sendErrorResponse(new \Exception("Erreur lors du transfert vers la DG"));
            }

            return $this->sendSuccessResponse('Transfert effectué avec succès', $workflowDocument);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendErrorResponse($e, 422);
        } catch (\Exception $e) {
            Log::error('Erreur lors du transfert vers DG: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'data' => $request->all()
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Transfert de l'expression vers la Logistique
     */
    public function transfertExpressionLogistique(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->transfertExpressionLogistique($request->all());
            return $this->sendSuccessResponse('Transfert effectué avec succès',$workflowDocument, );
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Transfert du bon de commande vers la Direction des Finances
     */
    public function transfertBonCommandeDEF(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->transfertBonCommandeDEF($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Transfert effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du transfert vers DEF: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Visa du bon de commande par la Direction des Finances
     */
    public function visaBonCommandeDF(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->visaBonCommandeDF($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Visa effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du visa DEF: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Transfert du bon de commande vers la Direction du Contrôle Budgétaire
     */
    public function transfertBonCommandeDCB(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->transfertBonCommandeDCB($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Transfert effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du transfert vers DCB: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Visa du bon de commande par la Direction du Contrôle Budgétaire
     */
    public function visaBonCommandeDCB(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->visaBonCommandeDCB($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Visa effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du visa DCB: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Transfert du bon de commande vers la Direction Générale
     */
    public function transfertBonCommandeDG(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->transfertBonCommandeDG($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Transfert effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du transfert vers DG: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Signature du bon de commande par la Direction Générale
     */
    public function signatureBonCommandeDG(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->signatureBonCommandeDG($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Signature effectuée avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors de la signature DG: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rejet de l'expression de besoin par la Direction Générale
     */
    public function rejetExpressionBesoinDG(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->rejetExpressionBesoinDG($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Rejet effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du rejet DG: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rejet du bon de commande par la Direction des Finances
     */
    public function rejetBonCommandeDEF(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->rejetBonCommandeDEF($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Rejet effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du rejet DEF: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rejet du bon de commande par la Direction du Contrôle Budgétaire
     */
    public function rejetBonCommandeDCB(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->rejetBonCommandeDCB($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Rejet effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du rejet DCB: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Rejet du bon de commande par la Direction Générale
     */
    public function rejetBonCommandeDG(Request $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowService->rejetBonCommandeDG($request->all());
            return $this->sendSuccessResponse($workflowDocument, 'Rejet effectué avec succès');
        } catch (\Exception $e) {
            Log::error('Erreur lors du rejet DG: ' . $e->getMessage());
            return $this->sendErrorResponse($e);
        }
    }
}
