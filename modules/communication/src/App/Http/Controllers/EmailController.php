<?php

namespace Asnec\Communication\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Services\EmailService;
use Asnec\Communication\App\Services\EmailManager;
use Asnec\Communication\App\Services\CommunicationManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmailController extends ApiResponse
{
    protected EmailService $emailService;
    protected EmailManager $emailManager;
    protected CommunicationManager $communicationManager;

    public function __construct(
        EmailService $emailService,
        EmailManager $emailManager,
        CommunicationManager $communicationManager
    ) {
        $this->emailService = $emailService;
        $this->emailManager = $emailManager;
        $this->communicationManager = $communicationManager;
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
            // Préparer les données pour la validation (inclure les fichiers)
            $data = $request->all();
            
            // Récupérer les fichiers séparément si présents
            if ($request->hasFile('attachments')) {
                $data['attachments'] = $request->file('attachments');
            }
            
            $validator = Validator::make($data, [
                'to' => 'required|email',
                'subject' => 'required|string|max:255',
                'body' => 'required|string',
                'lead_id' => 'nullable|integer|exists:leads,id',
                'opportunite_id' => 'nullable|integer|exists:opportunites,id',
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

            // Préparer les données pour le service (inclure les fichiers)
            $serviceData = $request->all();
            if ($request->hasFile('attachments')) {
                $serviceData['attachments'] = $request->file('attachments');
            } else {
                // S'assurer que la clé 'attachments' existe même si vide
                $serviceData['attachments'] = [];
            }
            
            $result = $this->emailService->sendEmail($serviceData);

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
                'opportunite_id' => $request->query('opportunite_id'),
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
     * Tester la connexion SMTP/Brevo
     *
     * @return JsonResponse
     */
    public function testConnection(Request $request): JsonResponse
    {
        try {
            $provider = $request->query('provider', 'brevo');
            $result = $this->emailManager->testConnection($provider);

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Connexion réussie au provider ' . $provider,
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Échec de la connexion',
                    $result,
                    500
                );
            }
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Obtenir les providers disponibles
     *
     * @return JsonResponse
     */
    public function getProviders(): JsonResponse
    {
        try {
            $result = $this->emailManager->getAvailableProviders();

            return $this->sendSuccessResponse(
                'Providers récupérés',
                $result['data'],
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email avec Brevo à un ou plusieurs destinataires
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendWithBrevo(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'to' => 'required|email',
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'from' => 'nullable|email',
                'from_name' => 'nullable|string|max:100',
                'reply_to' => 'nullable|email',
                'content_type' => 'nullable|in:html,text',
                'attachments' => 'nullable|array',
                'attachments.*.path' => 'required|string',
                'attachments.*.name' => 'nullable|string',
                'tags' => 'nullable|array',
                'track_opens' => 'nullable|boolean',
                'track_clicks' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $options = [
                'from' => $request->input('from'),
                'from_name' => $request->input('from_name'),
                'reply_to' => $request->input('reply_to'),
                'content_type' => $request->input('content_type', 'html'),
                'attachments' => $request->input('attachments', []),
                'tags' => $request->input('tags', []),
                'track_opens' => $request->input('track_opens', true),
                'track_clicks' => $request->input('track_clicks', true),
                'provider' => 'brevo'
            ];

            $result = $this->emailManager->send(
                $request->input('to'),
                $request->input('subject'),
                $request->input('message'),
                $options
            );

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Email envoyé avec succès via Brevo',
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi de l\'email',
                    $result,
                    500
                );
            }

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email en masse
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendBulk(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'recipients' => 'required|array|min:1|max:500',
                'recipients.*' => 'required|email',
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'from' => 'nullable|email',
                'from_name' => 'nullable|string|max:100',
                'content_type' => 'nullable|in:html,text',
                'batch_size' => 'nullable|integer|min:1|max:100',
                'provider' => 'nullable|string|in:brevo,smtp',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $options = [
                'from' => $request->input('from'),
                'from_name' => $request->input('from_name'),
                'content_type' => $request->input('content_type', 'html'),
                'batch_size' => $request->input('batch_size'),
                'provider' => $request->input('provider', 'brevo')
            ];

            $result = $this->emailManager->sendBulk(
                $request->input('recipients'),
                $request->input('subject'),
                $request->input('message'),
                $options
            );

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Emails envoyés en masse avec succès',
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi en masse',
                    $result,
                    500
                );
            }

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer avec template modifiable
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendWithTemplate(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'to' => 'required|email',
                'template_code' => 'required|string',
                'variables' => 'nullable|array',
                'subject' => 'nullable|string|max:255',
                'attachments' => 'nullable|array',
                'provider' => 'nullable|string|in:brevo,smtp',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $options = [
                'subject' => $request->input('subject'),
                'attachments' => $request->input('attachments', []),
                'provider' => $request->input('provider', 'brevo')
            ];

            $result = $this->emailManager->sendFromTemplate(
                $request->input('to'),
                $request->input('template_code'),
                $request->input('variables', []),
                $options
            );

            if ($result['success']) {
                return $this->sendSuccessResponse(
                    'Email envoyé depuis le template avec succès',
                    $result['data'],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi',
                    $result,
                    500
                );
            }

        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer les templates de proposition commerciale
     *
     * @return JsonResponse
     */
    public function getPropositionTemplates(): JsonResponse
    {
        try {
            $templates = $this->emailService->getPropositionTemplates();
            return $this->sendSuccessResponse($templates);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
