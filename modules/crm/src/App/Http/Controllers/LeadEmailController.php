<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Jobs\SendEmailJob;
use Asnec\Crm\App\Services\LeadService;
use Asnec\Crm\App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class LeadEmailController extends ApiResponse
{
    protected LeadService $leadService;

    public function __construct(LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

    /**
     * Envoyer un email à un lead (via Job asynchrone)
     *
     * POST /api/v1/crm/leads/{leadId}/send-email
     */
    public function sendToLead(Request $request, $leadId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'subject'              => 'required|string|max:255',
                'message'              => 'required|string',
                'content_type'         => 'nullable|in:html,text',
                'attachments'          => 'nullable|array',
                'attachments.*.path'   => 'required|string',
                'attachments.*.name'   => 'nullable|string',
                'tags'                 => 'nullable|array',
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
                return $this->sendErrorResponse("Le lead n'a pas d'adresse email", null, 400);
            }

            SendEmailJob::dispatch([
                'email'   => $email,
                'subject' => $request->input('subject'),
                'message' => $request->input('message'),
                'options' => [
                    'content_type'           => $request->input('content_type', 'html'),
                    'attachments'            => $request->input('attachments', []),
                    'tags'                   => array_merge(
                        ['crm', 'lead', "lead_id_{$leadId}"],
                        $request->input('tags', [])
                    ),
                    'track_opens'            => true,
                    'track_clicks'           => true,
                    'provider'               => 'brevo',
                    'historique_action'      => 'email_sent',
                    'historique_description' => "Email envoyé : " . $request->input('subject'),
                ],
                'lead_id' => (int) $leadId,
                'user_id' => Auth::id(),
            ]);

            return $this->sendSuccessResponse(
                'Email ajouté à la file d\'envoi',
                ['lead' => ['id' => $lead->id, 'email' => $email], 'queued' => true],
                202
            );

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendToLead error', [
                'lead_id' => $leadId,
                'error'   => $e->getMessage(),
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email à plusieurs leads (via Jobs asynchrones)
     *
     * POST /api/v1/crm/leads/send-bulk-email
     */
    public function sendBulkToLeads(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'lead_ids'     => 'required|array|min:1|max:500',
                'lead_ids.*'   => 'required|integer',
                'subject'      => 'required|string|max:255',
                'message'      => 'required|string',
                'content_type' => 'nullable|in:html,text',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $leadIds = $request->input('lead_ids');

            $leads = Lead::whereIn('id', $leadIds)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->get(['id', 'email']);

            if ($leads->isEmpty()) {
                return $this->sendErrorResponse('Aucun lead avec email trouvé', null, 404);
            }

            $userId    = Auth::id();
            $subject   = $request->input('subject');
            $message   = $request->input('message');
            $contentType = $request->input('content_type', 'html');
            $queued    = 0;

            foreach ($leads as $lead) {
                SendEmailJob::dispatch([
                    'email'   => $lead->email,
                    'subject' => $subject,
                    'message' => $message,
                    'options' => [
                        'content_type'           => $contentType,
                        'tags'                   => ['crm', 'lead', "lead_id_{$lead->id}", 'bulk_email'],
                        'provider'               => 'brevo',
                        'historique_action'      => 'email_sent_bulk',
                        'historique_description' => "Email en masse envoyé : {$subject}",
                    ],
                    'lead_id' => $lead->id,
                    'user_id' => $userId,
                ]);
                $queued++;
            }

            return $this->sendSuccessResponse(
                'Emails ajoutés à la file d\'envoi',
                ['total_leads' => count($leadIds), 'emails_queued' => $queued, 'queued' => true],
                202
            );

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendBulkToLeads error', ['error' => $e->getMessage()]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un email avec template à un lead (via Job asynchrone)
     *
     * POST /api/v1/crm/leads/{leadId}/send-template-email
     */
    public function sendTemplateToLead(Request $request, $leadId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'template_code' => 'required|string',
                'subject'       => 'nullable|string|max:255',
                'variables'     => 'nullable|array',
                'attachments'   => 'nullable|array',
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
                return $this->sendErrorResponse("Le lead n'a pas d'adresse email", null, 400);
            }

            // Enrichir les variables avec les données du lead
            $variables = array_merge([
                'lead_entreprise' => $lead->entreprise,
                'lead_nom'        => $lead->nom,
                'lead_prenom'     => $lead->prenom,
                'lead_secteur'    => $lead->secteurActivite->libelle ?? 'N/A',
                'lead_score'      => $lead->score,
            ], $request->input('variables', []));

            SendEmailJob::dispatch([
                'email'              => $email,
                'subject'            => $request->input('subject'),
                'template_code'      => $request->input('template_code'),
                'template_variables' => $variables,
                'options'            => [
                    'attachments'            => $request->input('attachments', []),
                    'tags'                   => ['crm', 'lead', "lead_id_{$leadId}", 'template'],
                    'provider'               => 'brevo',
                    'historique_action'      => 'email_sent_template',
                    'historique_description' => "Email template envoyé" .
                        ($request->input('subject') ? " : " . $request->input('subject') : ""),
                ],
                'lead_id' => (int) $leadId,
                'user_id' => Auth::id(),
            ]);

            return $this->sendSuccessResponse(
                'Email template ajouté à la file d\'envoi',
                ['lead' => ['id' => $lead->id, 'email' => $email], 'queued' => true],
                202
            );

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendTemplateToLead error', [
                'lead_id' => $leadId,
                'error'   => $e->getMessage(),
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer une proposition commerciale par email (via Job asynchrone)
     *
     * POST /api/v1/crm/leads/{leadId}/send-proposal
     */
    public function sendProposal(Request $request, $leadId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'proposal_file' => 'required|string',
                'subject'       => 'nullable|string|max:255',
                'message'       => 'nullable|string',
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
                return $this->sendErrorResponse("Le lead n'a pas d'adresse email", null, 400);
            }

            $subject = $request->input('subject') ?? "Proposition Commerciale - {$lead->entreprise}";
            $message = $request->input('message') ??
                "<h2>Proposition Commerciale - {$lead->entreprise}</h2>
                <p>Bonjour {$lead->nom} {$lead->prenom},</p>
                <p>Nous avons le plaisir de vous transmettre notre proposition commerciale en pièce jointe.</p>
                <p>N'hésitez pas à nous contacter pour toute question.</p>
                <p>Cordialement,<br>L'équipe ASNEC</p>";

            SendEmailJob::dispatch([
                'email'   => $email,
                'subject' => $subject,
                'message' => $message,
                'options' => [
                    'content_type' => 'html',
                    'attachments'  => [[
                        'path' => $request->input('proposal_file'),
                        'name' => "Proposition_Commerciale_{$lead->entreprise}.pdf",
                    ]],
                    'tags'                   => ['crm', 'lead', "lead_id_{$leadId}", 'proposal'],
                    'track_opens'            => true,
                    'track_clicks'           => true,
                    'provider'               => 'brevo',
                    'historique_action'      => 'email_sent_proposal',
                    'historique_description' => "Proposition commerciale envoyée : {$subject}",
                ],
                'lead_id' => (int) $leadId,
                'user_id' => Auth::id(),
            ]);

            return $this->sendSuccessResponse(
                'Proposition commerciale ajoutée à la file d\'envoi',
                ['lead' => ['id' => $lead->id, 'email' => $email], 'queued' => true],
                202
            );

        } catch (Exception $e) {
            Log::error('LeadEmailController::sendProposal error', [
                'lead_id' => $leadId,
                'error'   => $e->getMessage(),
            ]);
            return $this->sendExceptionResponse($e);
        }
    }
}
