<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Models\ExerciceComptable;
use Asnec\Comptabilite\App\Services\CloturExerciceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CloturExerciceController extends ApiResponse
{
    use AuthUserTrait;

    public function __construct(
        protected CloturExerciceService $service
    ) {}

    /**
     * Aperçu des soldes 6xx/7xx et du résultat prévu.
     * GET /comptabilite/exercices-comptables/{id}/apercu-cloture
     */
    public function apercu(int $id): JsonResponse
    {
        try {
            $exercice = ExerciceComptable::findOrFail($id);
            $apercu = $this->service->apercu($exercice);
            return $this->sendSuccessResponse('Aperçu de clôture calculé.', $apercu);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }

    /**
     * Génère l'écriture OD de centralisation du résultat.
     * POST /comptabilite/exercices-comptables/{id}/generer-ecritures-cloture
     */
    public function genererEcritures(int $id): JsonResponse
    {
        try {
            $exercice = ExerciceComptable::findOrFail($id);
            $ecriture = $this->service->genererEcritures($exercice, $this->getAuthenticatedUserId() ?? 0);
            return $this->sendSuccessResponse(
                'Écritures de clôture générées.',
                $ecriture->load('lignes')
            );
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e->getMessage());
        }
    }
}
