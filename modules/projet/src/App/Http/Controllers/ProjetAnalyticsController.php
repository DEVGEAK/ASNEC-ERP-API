<?php

namespace Asnec\Projet\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Projet\App\Services\ProjetAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjetAnalyticsController extends ApiResponse
{
    public function __construct(protected ProjetAnalyticsService $analyticsService) {}

    private function getParams(Request $request): array
    {
        $entrepriseId = $request->query('entreprise_id');
        $dateDebut    = $request->query('date_debut') ?: null;
        $dateFin      = $request->query('date_fin')   ?: null;
        return [$entrepriseId, $dateDebut, $dateFin];
    }

    public function overview(Request $request): JsonResponse
    {
        try {
            [$entrepriseId, $dateDebut, $dateFin] = $this->getParams($request);
            if (!$entrepriseId) {
                return $this->sendErrorResponse('Le paramètre entreprise_id est obligatoire.', [], 422);
            }
            $data = $this->analyticsService->overview((int) $entrepriseId, $dateDebut, $dateFin);
            return $this->sendSuccessResponse('Vue d\'ensemble analytics.', $data, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function avancement(Request $request): JsonResponse
    {
        try {
            [$entrepriseId, $dateDebut, $dateFin] = $this->getParams($request);
            if (!$entrepriseId) {
                return $this->sendErrorResponse('Le paramètre entreprise_id est obligatoire.', [], 422);
            }
            $data = $this->analyticsService->avancement((int) $entrepriseId, $dateDebut, $dateFin);
            return $this->sendSuccessResponse('Avancement des projets.', $data, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function charge(Request $request): JsonResponse
    {
        try {
            [$entrepriseId, $dateDebut, $dateFin] = $this->getParams($request);
            if (!$entrepriseId) {
                return $this->sendErrorResponse('Le paramètre entreprise_id est obligatoire.', [], 422);
            }
            $data = $this->analyticsService->charge((int) $entrepriseId, $dateDebut, $dateFin);
            return $this->sendSuccessResponse('Charge des équipes.', $data, 200);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
