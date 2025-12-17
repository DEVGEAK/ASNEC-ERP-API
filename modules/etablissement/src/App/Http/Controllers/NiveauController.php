<?php

namespace Asnec\Etablissement\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Etablissement\App\Models\Niveau;
use Exception;

class NiveauController extends ApiResponse
{
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $niveaux = Niveau::with('cycle')->get();
            return $this->sendSuccessResponse("Liste des niveaux", $niveaux);
        } catch (Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}

