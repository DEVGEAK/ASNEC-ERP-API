<?php

namespace Asnec\Communication\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Services\EmailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmailController extends ApiResponse
{
    protected EmailService $emailService;

    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }

    /**
     * Envoyer un email simple
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendEmail(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'to' => 'required|email',
                'subject' => 'required|string|max:255',
                'body' => 'required|string',
                'lead_id' => 'nullable|integer|exists:leads,id',
                'attachments' => 'nullable|array',
                'attachments.*' => 'file|max:10240', // Max 10MB par fichier
                'content_type' => 'nullable|in:text,html',
                'cc' => 'nullable|array',
                'cc.*' => 'email',
                'bcc' => 'nullable|array',
                'bcc.*' => 'email',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $result = $this->emailService->sendEmail($request->all());

            return $this->sendSuccessResponse(
                'Email envoyé avec succès',
                $result,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email avec template
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendTemplateEmail(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'to' => 'required|email',
                'template' => 'required|string',
                'variables' => 'nullable|array',
                'lead_id' => 'nullable|integer|exists:leads,id',
                'attachments' => 'nullable|array',
                'cc' => 'nullable|array',
                'cc.*' => 'email',
                'bcc' => 'nullable|array',
                'bcc.*' => 'email',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $result = $this->emailService->sendTemplateEmail($request->all());

            return $this->sendSuccessResponse(
                'Email envoyé avec succès',
                $result,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer l'historique des emails
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getEmailLogs(Request $request): JsonResponse
    {
        try {
            $filters = [
                'lead_id' => $request->query('lead_id'),
                'status' => $request->query('status'),
                'from_date' => $request->query('from_date'),
                'to_date' => $request->query('to_date'),
                'limit' => $request->query('limit', 50),
            ];

            $logs = $this->emailService->getEmailLogs($filters);

            return $this->sendSuccessResponse(
                'Historique des emails récupéré',
                $logs,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer le statut d'un email
     *
     * @param int $id
     * @return JsonResponse
     */
    public function getEmailStatus($id): JsonResponse
    {
        try {
            $status = $this->emailService->getEmailStatus($id);

            return $this->sendSuccessResponse(
                'Statut de l\'email récupéré',
                $status,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les templates disponibles
     *
     * @return JsonResponse
     */
    public function getTemplates(): JsonResponse
    {
        try {
            $templates = $this->emailService->getAvailableTemplates();

            return $this->sendSuccessResponse(
                'Templates récupérés',
                $templates,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Tester la connexion SMTP
     *
     * @return JsonResponse
     */
    public function testConnection(): JsonResponse
    {
        try {
            $result = $this->emailService->testSmtpConnection();

            return $this->sendSuccessResponse(
                'Test de connexion SMTP',
                $result,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
