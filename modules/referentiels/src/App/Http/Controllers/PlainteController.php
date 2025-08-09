<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StorePlainteRequest;
use Asnec\Referentiels\App\Http\Request\UpdatePlainteRequest;
use Asnec\Referentiels\App\Services\PlainteService;
use Exception;

class PlainteController extends ApiResponse
{
    protected PlainteService $plainteService;

    public function __construct(PlainteService $plainteService)
    {
        $this->plainteService = $plainteService;
    }

    public function getAllPlaintes()
    {
        try {
            $plaintes = $this->plainteService->getAllPlaintes();
            return $this->sendSuccessResponse("Liste des plaintes", $plaintes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllPlaintesServices()
    {
        try {
            $plaintes = $this->plainteService->getPlainteServices();
            return $this->sendSuccessResponse("Liste des plaintes du service", $plaintes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getPlainteById($id)
    {
        try {
            $plainte = $this->plainteService->getAllPlaintes($id);
            return $this->sendSuccessResponse("Plainte trouvée", $plainte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createPlainte(StorePlainteRequest $request)
    {
        try {
            $plainte = $this->plainteService->createPlainte($request->validated());
            return $this->sendSuccessResponse("Plainte créée", $plainte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updatePlainte(UpdatePlainteRequest $request, $id)
    {
        try {
            $plainte = $this->plainteService->updatePlainte($request->validated(), $id);
            return $this->sendSuccessResponse("Plainte modifiée", $plainte);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deletePlainte($id)
    {
        try {
            $this->plainteService->deletePlainte($id);
            return $this->sendSuccessResponse("Plainte supprimée");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
