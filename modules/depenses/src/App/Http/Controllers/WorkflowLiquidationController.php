<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\ShareDocumentRequest;
use Asnec\Depenses\App\Http\Requests\RejectDocumentRequest;
use Asnec\Depenses\App\Http\Requests\ValidateLiquidationRequest;
use Asnec\Depenses\App\Http\Requests\ProcessPaymentRequest;
use Asnec\Depenses\App\Http\Requests\GeneratePaymentOrderRequest;
use Asnec\Depenses\App\Services\WorkflowLiquidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class WorkflowLiquidationController extends ApiResponse
{
    protected WorkflowLiquidationService $workflowLiquidationService;

    public function __construct(WorkflowLiquidationService $workflowLiquidationService)
    {
        $this->workflowLiquidationService = $workflowLiquidationService;
    }

    /**
     * Share a liquidation document with another department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function share(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowLiquidationService->shareDocument($request->validated());
            return $this->sendSuccessResponse("Document de liquidation partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Reject a liquidation document
     *
     * @param int $id
     * @param RejectDocumentRequest $request
     * @return JsonResponse
     */
    public function reject(int $id, RejectDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowLiquidationService->rejectDocument($id, $request->validated());
            return $this->sendSuccessResponse("Document de liquidation rejeté avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Validate a liquidation document
     *
     * @param int $id
     * @param ValidateLiquidationRequest $request
     * @return JsonResponse
     */
    public function validate(int $id, ValidateLiquidationRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowLiquidationService->validateLiquidation($id, $request->validated());
            return $this->sendSuccessResponse("Document de liquidation validé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Process payment for a liquidation document
     *
     * @param int $id
     * @param ProcessPaymentRequest $request
     * @return JsonResponse
     */
    public function processPayment(int $id, ProcessPaymentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowLiquidationService->processPayment($id, $request->validated());
            return $this->sendSuccessResponse("Paiement traité avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Generate payment order for a liquidation document
     *
     * @param int $id
     * @param GeneratePaymentOrderRequest $request
     * @return JsonResponse
     */
    public function generatePaymentOrder(int $id, GeneratePaymentOrderRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowLiquidationService->generatePaymentOrder($id, $request->validated());
            return $this->sendSuccessResponse("Ordre de paiement généré avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Get liquidation document history
     *
     * @param int $documentId
     * @return JsonResponse
     */
    public function history(int $documentId): JsonResponse
    {
        try {
            $history = $this->workflowLiquidationService->getDocumentHistory($documentId);
            return $this->sendSuccessResponse("Historique du document de liquidation récupéré avec succès", $history);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 