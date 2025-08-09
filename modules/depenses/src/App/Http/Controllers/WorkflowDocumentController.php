<?php

namespace Asnec\Depenses\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Depenses\App\Http\Requests\ShareDocumentRequest;
use Asnec\Depenses\App\Http\Requests\RejectDocumentRequest;
use Asnec\Depenses\App\Services\WorkflowDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Asnec\Depenses\App\Http\Requests\SignDocumentDGRequest;

class WorkflowDocumentController extends ApiResponse
{
    protected WorkflowDocumentService $workflowDocumentService;

    public function __construct(WorkflowDocumentService $workflowDocumentService)
    {
        $this->workflowDocumentService = $workflowDocumentService;
    }

    /**
     * Share a document with another department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function share(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareDocument($request->validated());

            return $this->sendSuccessResponse("Document partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a document with another department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareDLP(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareDocumentDLP($request->validated());

            return $this->sendSuccessResponse("Document partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a document with DEF department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareDEF(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareDocumentDEF($request->validated());

            return $this->sendSuccessResponse("Document partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a document with DCB department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareDCB(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareDocumentDCB($request->validated());

            return $this->sendSuccessResponse("Document partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a document with DCB department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareDG(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareDocumentDG($request->validated());

            return $this->sendSuccessResponse("Document partagé avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Reject a document and send it back to the sender
     *
     * @param int $id
     * @param RejectDocumentRequest $request
     * @return JsonResponse
     */
    public function reject(int $id, RejectDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->rejectDocument($id, $request->validated());

            return $this->sendSuccessResponse("Document rejeté avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Reject a document and send it back to the sender
     *
     * @param int $id
     * @param RejectDocumentRequest $request
     * @return JsonResponse
     */
    public function rejectMandatDepense(int $id, RejectDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->rejectMandatDepense($id, $request->validated());

            return $this->sendSuccessResponse("Document rejeté avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function signDocumentDG(SignDocumentDGRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->signDocumentDG($request->validated());
            return $this->sendSuccessResponse("Document signé par le DG avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a mandat with DCB department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareMandatToDCB(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareMandatToDCB($request->validated());
            return $this->sendSuccessResponse("Mandat partagé avec le DCB avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a mandat with DG department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareMandatToDG(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareMandatToDG($request->validated());
            return $this->sendSuccessResponse("Mandat partagé avec le DG avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Sign a mandat by DG
     *
     * @param SignDocumentDGRequest $request
     * @return JsonResponse
     */
    public function signMandatDG(SignDocumentDGRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->signMandatDG($request->validated());
            return $this->sendSuccessResponse("Mandat signé par le DG avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a mandat with Agent Comptable department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareMandatToAgentComptable(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareMandatToAgentComptable($request->validated());
            return $this->sendSuccessResponse("Mandat partagé avec l'Agent Comptable avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a mandat with Service Depenses department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareMandatToServiceDepenses(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareMandatToServiceDepenses($request->validated());
            return $this->sendSuccessResponse("Mandat partagé avec le Service Dépenses avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Share a mandat with Service Fonds et Valeurs department
     *
     * @param ShareDocumentRequest $request
     * @return JsonResponse
     */
    public function shareMandatToServiceFondsEtValeurs(ShareDocumentRequest $request): JsonResponse
    {
        try {
            $workflowDocument = $this->workflowDocumentService->shareMandatToServiceFondsEtValeurs($request->validated());
            return $this->sendSuccessResponse("Mandat partagé avec le Service Fonds et Valeurs avec succès", $workflowDocument);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
