<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Services\EleveService;
use Exception;
use Illuminate\Http\Request;

class EleveController extends ApiResponse
{
    protected EleveService $eleveService;

    public function __construct(EleveService $eleveService)
    {
        $this->eleveService = $eleveService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $eleves = $this->eleveService->getAllEleves();
            return $this->sendSuccessResponse("Liste des élèves", $eleves);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $eleve = $this->eleveService->showEleve($id);
            return $this->sendSuccessResponse("Élève trouvé", $eleve);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

