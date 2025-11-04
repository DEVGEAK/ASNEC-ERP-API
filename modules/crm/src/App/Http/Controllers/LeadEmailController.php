<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Services\EmailManager;
use Asnec\Crm\App\Services\LeadService;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueLead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class LeadEmailController extends ApiResponse
{
    protected EmailManager $emailManager;
    protected LeadService $leadService;

    public function __construct(
        EmailManager $emailManager,
        LeadService $leadService
    ) {
        $this->emailManager = $emailManager;
        $this->leadService = $leadService;
    }

    /**
     * Envoyer un email à un lead
     *
     * POST /api/v1/crm/leads/{leadId}/send-email
     */
    public function sendToLead(Request $request, $leadId): JsonResponse
    {
        try {
            // Validation
            $validator = Validator::make($request->all(), [
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'template_code' => 'nullable|string',
                'content_type' => 'nullable|in:html,text',
                'attachments' => 'nullable|array',
                'attachments.*.path' => 'required|string',
                'attachments.*.name' => 'nullable|string',
                'tags' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            // Récupérer le lead
            $lead = $this->leadService->getLead($leadId);

            if (!$lead) {
                return $this->sendErrorResponse('Lead introuvable', null, 404);
            }

            // Vérifier qu'il y a une adresse email
            $email = $lead->email;
            if (empty($email)) {
                return $this->sendErrorResponse('Le lead n\'a pas d\'adresse email', null, 400);
            }

            // Options d'envoi
            $options = [
                'content_type' => $request->input('content_type', 'html'),
                'attachments' => $request->input('attachments', []),
                'tags' => array_merge(
                    ['crm', 'lead', "lead_id_{$leadId}"],
                    $request->input('tags', [])
                ),
                'track_opens' => true,
                'track_clicks' => true,
                'provider' => 'brevo'
            ];

            // Envoyer l'email
            $result = $this->emailManager->send(
                $email,
                $request->input('subject'),
                $request->input('message'),
                $options
            );

            if ($result['success']) {
                // Mettre à jour date_derniere_interaction du lead
                $leadModel = Lead::find($leadId);
                if ($leadModel) {
                    $leadModel->date_derniere_interaction = now();
                    $leadModel->saveQuietly();
                }

                // Enregistrer dans l'historique du lead
                HistoriqueLead::log(
                    $leadId,
                    'email_sent',
                    "Email envoyé : " . $request->input('subject'),
                    [
                        'entity_type' => 'email',
                        'recipient' => $email,
                        'subject' => $request->input('subject'),
                        'message_id' => $result['data']['message_id'] ?? null,
                        'content_type' => $request->input('content_type', 'html'),
                    ]
                );

                // Logger l'envoi dans l'historique du lead
                Log::info("Email envoyé au lead", [
                    'lead_id' => $leadId,
                    'email' => $email,
                    'message_id' => $result['data']['message_id'] ?? null
                ]);

                return $this->sendSuccessResponse(
                    'Email envoyé avec succès au lead',
                    [
                        'lead' => [
                            'id' => $lead->id,
                            'name' => $lead->entreprise,
                            'email' => $email
                        ],
                        'email_result' => $result['data']
                    ],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi de l\'email',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendToLead error', [
                'lead_id' => $leadId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email à plusieurs leads
     *
     * POST /api/v1/crm/leads/send-bulk-email
     */
    public function sendBulkToLeads(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'lead_ids' => 'required|array|min:1|max:500',
                'lead_ids.*' => 'required|integer',
                'subject' => 'required|string|max:255',
                'message' => 'required|string',
                'content_type' => 'nullable|in:html,text',
                'batch_size' => 'nullable|integer|min:1|max:100',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $leadIds = $request->input('lead_ids');

            // Récupérer les leads et leurs emails
            $leads = Lead::whereIn('id', $leadIds)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->get();

            if ($leads->isEmpty()) {
                return $this->sendErrorResponse('Aucun lead avec email trouvé', null, 404);
            }

            $recipients = $leads->pluck('email')->toArray();

            // Options d'envoi
            $options = [
                'content_type' => $request->input('content_type', 'html'),
                'batch_size' => $request->input('batch_size'),
                'tags' => ['crm', 'lead', 'bulk_email'],
                'provider' => 'brevo'
            ];

            // Envoyer les emails en masse
            $result = $this->emailManager->sendBulk(
                $recipients,
                $request->input('subject'),
                $request->input('message'),
                $options
            );

            if ($result['success']) {
                // Mettre à jour date_derniere_interaction pour tous les leads
                Lead::whereIn('id', $leadIds)->update([
                    'date_derniere_interaction' => now()
                ]);

                // Enregistrer dans l'historique de chaque lead
                foreach ($leadIds as $leadId) {
                    HistoriqueLead::log(
                        $leadId,
                        'email_sent_bulk',
                        "Email en masse envoyé : " . $request->input('subject'),
                        [
                            'entity_type' => 'email',
                            'subject' => $request->input('subject'),
                            'is_bulk' => true,
                            'total_recipients' => count($recipients),
                        ]
                    );
                }

                Log::info("Emails envoyés en masse aux leads", [
                    'lead_count' => count($leadIds),
                    'recipients_count' => count($recipients),
                    'result' => $result['data']
                ]);

                return $this->sendSuccessResponse(
                    'Emails envoyés en masse avec succès',
                    [
                        'total_leads' => count($leadIds),
                        'emails_sent' => count($recipients),
                        'email_result' => $result['data']
                    ],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi en masse',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendBulkToLeads error', [
                'error' => $e->getMessage()
            ]);

            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email avec template à un lead
     *
     * POST /api/v1/crm/leads/{leadId}/send-template-email
     */
    public function sendTemplateToLead(Request $request, $leadId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'template_code' => 'required|string',
                'subject' => 'nullable|string|max:255',
                'variables' => 'nullable|array',
                'attachments' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            // Récupérer le lead
            $lead = $this->leadService->getLead($leadId);

            if (!$lead) {
                return $this->sendErrorResponse('Lead introuvable', null, 404);
            }

            $email = $lead->email;
            if (empty($email)) {
                return $this->sendErrorResponse('Le lead n\'a pas d\'adresse email', null, 400);
            }

            // Variables pour le template (enrichies avec les données du lead)
            $variables = array_merge([
                'lead_entreprise' => $lead->entreprise,
                'lead_nom' => $lead->nom,
                'lead_prenom' => $lead->prenom,
                'lead_secteur' => $lead->secteurActivite->libelle ?? 'N/A',
                'lead_score' => $lead->score,
            ], $request->input('variables', []));

            // Options d'envoi
            $options = [
                'subject' => $request->input('subject'),
                'attachments' => $request->input('attachments', []),
                'tags' => ['crm', 'lead', "lead_id_{$leadId}", 'template'],
                'provider' => 'brevo'
            ];

            // Envoyer avec template
            $result = $this->emailManager->sendFromTemplate(
                $email,
                $request->input('template_code'),
                $variables,
                $options
            );

            if ($result['success']) {
                // Mettre à jour date_derniere_interaction du lead
                $leadModel = Lead::find($leadId);
                if ($leadModel) {
                    $leadModel->date_derniere_interaction = now();
                    $leadModel->saveQuietly();
                }

                // Enregistrer dans l'historique du lead
                HistoriqueLead::log(
                    $leadId,
                    'email_sent_template',
                    "Email template envoyé" . ($request->input('subject') ? " : " . $request->input('subject') : ""),
                    [
                        'entity_type' => 'email',
                        'recipient' => $email,
                        'template_code' => $request->input('template_code'),
                        'subject' => $request->input('subject'),
                        'is_template' => true,
                    ]
                );

                return $this->sendSuccessResponse(
                    'Email template envoyé avec succès au lead',
                    [
                        'lead' => [
                            'id' => $lead->id,
                            'name' => $lead->entreprise,
                            'email' => $email
                        ],
                        'email_result' => $result['data']
                    ],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendTemplateToLead error', [
                'lead_id' => $leadId,
                'error' => $e->getMessage()
            ]);

            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email avec proposition commerciale au lead
     *
     * POST /api/v1/crm/leads/{leadId}/send-proposal
     */
    public function sendProposal(Request $request, $leadId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'proposal_file' => 'required|string', // Chemin vers le fichier PDF
                'subject' => 'nullable|string|max:255',
                'message' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $lead = $this->leadService->getLead($leadId);

            if (!$lead) {
                return $this->sendErrorResponse('Lead introuvable', null, 404);
            }

            $email = $lead->email;
            if (empty($email)) {
                return $this->sendErrorResponse('Le lead n\'a pas d\'adresse email', null, 400);
            }

            // Message par défaut si non fourni
            $message = $request->input('message') ??
                "<h2>Proposition Commerciale - {$lead->entreprise}</h2>
                <p>Bonjour {$lead->nom} {$lead->prenom},</p>
                <p>Nous avons le plaisir de vous transmettre notre proposition commerciale en pièce jointe.</p>
                <p>N'hésitez pas à nous contacter pour toute question.</p>
                <p>Cordialement,<br>L'équipe ASNEC</p>";

            $subject = $request->input('subject') ?? "Proposition Commerciale - {$lead->entreprise}";

            // Préparer la pièce jointe
            $attachments = [[
                'path' => $request->input('proposal_file'),
                'name' => "Proposition_Commerciale_{$lead->entreprise}.pdf"
            ]];

            $options = [
                'content_type' => 'html',
                'attachments' => $attachments,
                'tags' => ['crm', 'lead', "lead_id_{$leadId}", 'proposal'],
                'track_opens' => true,
                'track_clicks' => true,
                'provider' => 'brevo'
            ];

            $result = $this->emailManager->send(
                $email,
                $subject,
                $message,
                $options
            );

            if ($result['success']) {
                // Mettre à jour date_derniere_interaction du lead
                $leadModel = Lead::find($leadId);
                if ($leadModel) {
                    $leadModel->date_derniere_interaction = now();
                    $leadModel->saveQuietly();
                }

                // Enregistrer dans l'historique du lead
                HistoriqueLead::log(
                    $leadId,
                    'email_sent_proposal',
                    "Proposition commerciale envoyée par email : " . $subject,
                    [
                        'entity_type' => 'email',
                        'recipient' => $email,
                        'subject' => $subject,
                        'is_proposal' => true,
                        'proposal_file' => $request->input('proposal_file'),
                    ]
                );

                return $this->sendSuccessResponse(
                    'Proposition commerciale envoyée avec succès',
                    [
                        'lead' => [
                            'id' => $lead->id,
                            'name' => $lead->entreprise,
                            'email' => $email
                        ],
                        'email_result' => $result['data']
                    ],
                    200
                );
            } else {
                return $this->sendErrorResponse(
                    'Erreur lors de l\'envoi',
                    $result,
                    500
                );
            }

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendProposal error', [
                'lead_id' => $leadId,
                'error' => $e->getMessage()
            ]);

            return $this->sendExceptionResponse($e);
        }
    }
}
