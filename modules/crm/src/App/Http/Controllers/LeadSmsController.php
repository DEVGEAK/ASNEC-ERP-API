<?php

namespace Asnec\Crm\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Jobs\SendSmsJob;
use Asnec\Crm\App\Services\LeadService;
use Asnec\Crm\App\Models\Lead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class LeadSmsController extends ApiResponse
{
    protected LeadService $leadService;

    public function __construct(LeadService $leadService)
    {
        $this->leadService = $leadService;
    }

    /**
     * Envoyer un SMS à un lead (via Job asynchrone)
     *
     * POST /api/v1/crm/leads/{leadId}/send-sms
     */
    public function sendToLead(Request $request, $leadId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'message' => 'required|string|max:1600',
                'phone'   => 'nullable|string|max:20', // override du numéro du lead
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $lead = $this->leadService->getLead($leadId);
            if (!$lead) {
                return $this->sendErrorResponse('Lead introuvable', null, 404);
            }

            // Utiliser le numéro fourni ou celui du lead
            $phone = $request->input('phone') ?: $lead->telephone;
            if (empty($phone)) {
                return $this->sendErrorResponse("Le lead n'a pas de numéro de téléphone", null, 400);
            }

            SendSmsJob::dispatchSms(
                $phone,
                $request->input('message'),
                [
                    'lead_id'                => (int) $leadId,
                    'tags'                   => ['crm', 'lead', "lead_id_{$leadId}"],
                    'historique_action'      => 'sms_sent',
                    'historique_description' => "SMS envoyé : " . mb_substr($request->input('message'), 0, 80),
                ],
                Auth::id(),
                "lead_{$leadId}"
            );

            return $this->sendSuccessResponse(
                'SMS ajouté à la file d\'envoi',
                ['lead' => ['id' => $lead->id, 'phone' => $phone], 'queued' => true],
                202
            );

        } catch (Exception $e) {
            Log::error('LeadSmsController::sendToLead error', [
                'lead_id' => $leadId,
                'error'   => $e->getMessage(),
            ]);
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Envoyer un SMS à plusieurs leads (via Jobs asynchrones)
     *
     * POST /api/v1/crm/leads/send-bulk-sms
     */
    public function sendBulkToLeads(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'lead_ids'   => 'required|array|min:1|max:500',
                'lead_ids.*' => 'required|integer',
                'message'    => 'required|string|max:1600',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $leadIds = $request->input('lead_ids');

            $leads = Lead::whereIn('id', $leadIds)
                ->whereNotNull('telephone')
                ->where('telephone', '!=', '')
                ->get(['id', 'telephone']);

            if ($leads->isEmpty()) {
                return $this->sendErrorResponse('Aucun lead avec numéro de téléphone trouvé', null, 404);
            }

            $userId  = Auth::id();
            $message = $request->input('message');
            $queued  = 0;

            foreach ($leads as $lead) {
                SendSmsJob::dispatchSms(
                    $lead->telephone,
                    $message,
                    [
                        'lead_id'                => $lead->id,
                        'tags'                   => ['crm', 'lead', "lead_id_{$lead->id}", 'bulk_sms'],
                        'historique_action'      => 'sms_sent_bulk',
                        'historique_description' => "SMS en masse envoyé : " . mb_substr($message, 0, 80),
                    ],
                    $userId,
                    "lead_{$lead->id}_bulk"
                );
                $queued++;
            }

            return $this->sendSuccessResponse(
                'SMS ajoutés à la file d\'envoi',
                ['total_leads' => count($leadIds), 'sms_queued' => $queued, 'queued' => true],
                202
            );

        } catch (Exception $e) {
            Log::error('LeadSmsController::sendBulkToLeads error', ['error' => $e->getMessage()]);
            return $this->sendExceptionResponse($e);
        }
    }
}
