<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\ShareDocumentRequest;
use Asnec\Depenses\App\Http\Requests\RejectDocumentRequest;
use Asnec\Depenses\App\Http\Requests\ValidateAccountingRequest;
use Asnec\Depenses\App\Http\Requests\RecordAccountingEntryRequest;
use Asnec\Depenses\App\Http\Requests\GenerateAccountingReportRequest;
use Asnec\Depenses\App\Services\WorkflowComptabiliteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class WorkflowComptabiliteController extends ApiResponse
{
    protected WorkflowComptabiliteService $workflowComptabiliteService;

    public function __construct(WorkflowComptabiliteService $workflowComptabiliteService)
    {
        $this->workflowComptabiliteService = $workflowComptabiliteService;
    }

    /**
     * Share an accounting document with another department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function share(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowComptabiliteService->shareDocument($request->validated());
            return $this->sendSuccessResponse("Document comptable partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Reject an accounting document
     *
     * @param int $id
     * @param RejectDocumentRequest $request
     * @return JsonResponse
     */
    public function reject(int $id, RejectDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowComptabiliteService->rejectDocument($id, $request->validated());
            return $this->sendSuccessResponse("Document comptable rejeté avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Validate an accounting document
     *
     * @param int $id
     * @param ValidateAccountingRequest $request
     * @return JsonResponse
     */
    public function validate(int $id, ValidateAccountingRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowComptabiliteService->validateAccounting($id, $request->validated());
            return $this->sendSuccessResponse("Document comptable validé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Record an accounting entry
     *
     * @param int $id
     * @param RecordAccountingEntryRequest $request
     * @return JsonResponse
     */
    public function recordEntry(int $id, RecordAccountingEntryRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowComptabiliteService->recordAccountingEntry($id, $request->validated());
            return $this->sendSuccessResponse("Écriture comptable enregistrée avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Generate an accounting report
     *
     * @param int $id
     * @param GenerateAccountingReportRequest $request
     * @return JsonResponse
     */
    public function generateReport(int $id, GenerateAccountingReportRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowComptabiliteService->generateAccountingReport($id, $request->validated());
            return $this->sendSuccessResponse("Rapport comptable généré avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Get accounting document history
     *
     * @param int $documentId
     * @return JsonResponse
     */
    public function history(int $documentId): JsonResponse
    {
        try {
            $history = $this->workflowComptabiliteService->getDocumentHistory($documentId);
            return $this->sendSuccessResponse("Historique du document comptable récupéré avec succès", $history);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
} 