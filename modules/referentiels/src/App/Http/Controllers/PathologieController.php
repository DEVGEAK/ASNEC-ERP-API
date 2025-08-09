<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StorePathologieRequest;
use Asnec\Referentiels\App\Http\Request\UpdatePathologieRequest;
use Asnec\Referentiels\App\Services\PathologieService;
use Exception;

class PathologieController extends ApiResponse
{
    protected PathologieService $pathologieService;

    public function __construct(PathologieService $pathologieService)
    {
        $this->pathologieService = $pathologieService;
    }

    public function getAllPathologies()
    {
        try {
            $pathologies = $this->pathologieService->getAllPathologies();
            return $this->sendSuccessResponse("Liste des pathologies", $pathologies);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllPathologiesServices()
    {
        try {
            $pathologies = $this->pathologieService->getPathologieServices();
            return $this->sendSuccessResponse("Liste des pathologies du services", $pathologies);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPathologieById($id)
    {
        try {
            $pathologie = $this->pathologieService->getAllPathologies($id);
            return $this->sendSuccessResponse("Pathologie trouvée", $pathologie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createPathologie(StorePathologieRequest $request)
    {
        try {
            $pathologie = $this->pathologieService->createPathologie($request->validated());
            return $this->sendSuccessResponse("Pathologie créée", $pathologie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updatePathologie(UpdatePathologieRequest $request, $id)
    {
        try {
            $pathologie = $this->pathologieService->updatePathologie($request->validated(), $id);
            return $this->sendSuccessResponse("Pathologie modifiée", $pathologie);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deletePathologie($id)
    {
        try {
            $this->pathologieService->deletePathologie($id);
            return $this->sendSuccessResponse("Pathologie supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
