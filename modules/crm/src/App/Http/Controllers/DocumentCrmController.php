<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Models\Document;
use App\Services\DocumentUploadService;
use App\Traits\AuthUserTrait;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DocumentCrmController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(private DocumentUploadService $documentService) {}

    /**
     * Récupérer les documents d'un lead
     */
    public function getByLead(int $leadId): \Illuminate\Http\JsonResponse
    {
        try {
            $documents = Document::where('lead_id', $leadId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendSuccessResponse("Documents du lead", $documents);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Récupérer les documents d'une opportunité
     */
    public function getByOpportunite(int $opportuniteId): \Illuminate\Http\JsonResponse
    {
        try {
            $documents = Document::where('opportunite_id', $opportuniteId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->sendSuccessResponse("Documents de l'opportunité", $documents);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Uploader un document (lead ou opportunité)
     */
    public function upload(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'file'           => 'required|file|max:10240|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,txt',
                'lead_id'        => 'nullable|exists:leads,id',
                'opportunite_id' => 'nullable|exists:opportunites,id',
            ]);

            if (!$request->lead_id && !$request->opportunite_id) {
                throw new Exception("Un lead_id ou un opportunite_id est requis.");
            }

            $context = array_filter([
                'lead_id'        => $request->lead_id,
                'opportunite_id' => $request->opportunite_id,
            ]);

            $document = $this->documentService->upload($request->file('file'), $context);

            return $this->sendSuccessResponse("Document uploadé avec succès", $document, 201);
        } catch (Exception $e) {
            Log::error("DocumentCrmController::upload - Erreur", [
                'error' => $e->getMessage(),
            ]);
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Supprimer un document
     */
    public function destroy(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $document = Document::findOrFail($id);
            $this->documentService->delete($document);

            return $this->sendSuccessResponse("Document supprimé avec succès", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
