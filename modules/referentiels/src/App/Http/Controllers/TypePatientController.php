<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Controllers\Controller;
use Asnec\Raa\App\Http\Request\TypePatientRequest;
use Asnec\Referentiels\App\Models\TypePatient;
use Illuminate\Http\Request;

class TypePatientController extends ApiResponse
{
    /**
     * Display a listing of the resource.
     */
    public function index(): \Illuminate\Http\JsonResponse
    {
        try {
            $typePatients = TypePatient::all();
            return $this->sendSuccessResponse('Liste des types de patients', $typePatients);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TypePatientRequest $request): \Illuminate\Http\JsonResponse{
        try {
            $typePatient = TypePatient::create($request->validated());
            return $this->sendSuccessResponse('Type de patient cree avec succes', $typePatient);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
