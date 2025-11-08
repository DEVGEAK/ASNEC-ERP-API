<?php

namespace Asnec\Communication\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Communication\App\Services\SmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SmsController extends ApiResponse
{
    protected SmsService $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService;
    }

    /**
     * Envoyer un SMS simple
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendSms(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'phone' => 'required|string',
                'message' => 'required|string|max:160',
                'lead_id' => 'nullable|integer|exists:leads,id',
                'opportunite_id' => 'nullable|integer|exists:opportunites,id',
                'options' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $result = $this->smsService->sendSms($request->all());

            return $this->sendSuccessResponse(
                'SMS envoyé avec succès',
                $result,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer l'historique des SMS
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getSmsLogs(Request $request): JsonResponse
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

            $logs = $this->smsService->getSmsLogs($filters);

            return $this->sendSuccessResponse(
                'Historique des SMS récupéré',
                $logs,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Récupérer le statut d'un SMS
     *
     * @param int $id
     * @return JsonResponse
     */
    public function getSmsStatus($id): JsonResponse
    {
        try {
            $status = $this->smsService->getSmsStatus($id);

            return $this->sendSuccessResponse(
                'Statut du SMS récupéré',
                $status,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Tester la connexion SMS
     *
     * @return JsonResponse
     */
    public function testConnection(): JsonResponse
    {
        try {
            $result = $this->smsService->testSmsConnection();

            return $this->sendSuccessResponse(
                'Test de connexion SMS',
                $result,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Obtenir les limites SMS
     *
     * @return JsonResponse
     */
    public function getSmsLimits(): JsonResponse
    {
        try {
            $limits = $this->smsService->getSmsLimits();

            return $this->sendSuccessResponse(
                'Limites SMS récupérées',
                $limits,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    /**
     * Calculer le nombre de SMS
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function calculateSmsCount(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'message' => 'required|string',
            ]);

            if ($validator->fails()) {
                return $this->sendErrorResponse('Validation échouée', $validator->errors(), 422);
            }

            $result = $this->smsService->calculateSmsCount($request->input('message'));

            return $this->sendSuccessResponse(
                'Calcul du nombre de SMS',
                $result,
                200
            );
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
