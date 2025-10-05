<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StorePropositionHypotheseRequest;
use Asnec\Referentiels\App\Http\Request\UpdatePropositionHypotheseRequest;
use Asnec\Referentiels\App\Services\PropositionHypotheseService;
use Exception;

class PropositionHypotheseController extends ApiResponse
{
    protected PropositionHypotheseService $propositionHypotheseService;

    public function __construct(PropositionHypotheseService $propositionHypotheseService)
    {
        $this->propositionHypotheseService = $propositionHypotheseService;
    }

    public function getAllPropositionHypotheses()
    {
        try {
            $propositionHypotheses = $this->propositionHypotheseService->getAllPropositionHypotheses();
            return $this->sendSuccessResponse("Liste des propositions d'hypothèses", $propositionHypotheses);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPropositionHypotheseById($id)
    {
        try {
            $propositionHypothese = $this->propositionHypotheseService->getAllPropositionHypotheses($id);
            return $this->sendSuccessResponse("Proposition d'hypothèse trouvée", $propositionHypothese);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createPropositionHypothese(StorePropositionHypotheseRequest $request)
    {
        try {
            $propositionHypothese = $this->propositionHypotheseService->createPropositionHypothese($request->validated());
            return $this->sendSuccessResponse("Proposition d'hypothèse créée", $propositionHypothese);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updatePropositionHypothese(UpdatePropositionHypotheseRequest $request, $id)
    {
        try {
            $propositionHypothese = $this->propositionHypotheseService->updatePropositionHypothese($request->validated(), $id);
            return $this->sendSuccessResponse("Proposition d'hypothèse modifiée", $propositionHypothese);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deletePropositionHypothese($id)
    {
        try {
            $this->propositionHypotheseService->deletePropositionHypothese($id);
            return $this->sendSuccessResponse("Proposition d'hypothèse supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
