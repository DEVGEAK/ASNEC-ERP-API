<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Models\TypePrestation;

class TypePrestationController extends ApiResponse
{
    public function getAllTypePrestations(): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrestations = TypePrestation::with("prestations.tarifications")->get();
            return $this->sendSuccessResponse('Liste des prestations', $typePrestations);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function getTypePrestationBydId(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $typePrestation = TypePrestation::with("prestations.tarifications")->find($id);
            return $this->sendSuccessResponse('Type de prestation', $typePrestation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }
}
