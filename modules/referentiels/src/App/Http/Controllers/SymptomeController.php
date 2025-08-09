<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreSymptomeRequest;
use Asnec\Referentiels\App\Http\Request\UpdateSymptomeRequest;
use Asnec\Referentiels\App\Services\SymptomeService;
use Exception;

class SymptomeController extends ApiResponse
{
    protected SymptomeService $symptomeService;

    public function __construct(SymptomeService $symptomeService)
    {
        $this->symptomeService = $symptomeService;
    }

    public function getAllSymptomes()
    {
        try {
            $symptomes = $this->symptomeService->getAllSymptomes();
            return $this->sendSuccessResponse("Liste des symptômes", $symptomes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAllSymptomesServices()
    {
        try {
            $symptomes = $this->symptomeService->getSymptomesServices();
            return $this->sendSuccessResponse("Liste des symptômes du services", $symptomes);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getSymptomeById($id)
    {
        try {
            $symptome = $this->symptomeService->getAllSymptomes($id);
            return $this->sendSuccessResponse("Symptôme trouvé", $symptome);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createSymptome(StoreSymptomeRequest $request)
    {
        try {
            $symptome = $this->symptomeService->createSymptome($request->validated());
            return $this->sendSuccessResponse("Symptôme créé", $symptome);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateSymptome(UpdateSymptomeRequest $request, $id)
    {
        try {
            $symptome = $this->symptomeService->updateSymptome($request->validated(), $id);
            return $this->sendSuccessResponse("Symptôme modifié", $symptome);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteSymptome($id)
    {
        try {
            $this->symptomeService->deleteSymptome($id);
            return $this->sendSuccessResponse("Symptôme supprimé");
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
