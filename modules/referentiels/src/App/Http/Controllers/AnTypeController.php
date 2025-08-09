<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreAnTypeRequest;
use Asnec\Referentiels\App\Http\Request\UpdateAnTypeRequest;
use Asnec\Referentiels\App\Models\AntecedentType;

class AnTypeController extends ApiResponse
{
    protected $relations = [
        "parent",
        "enfants",
        "created_by.agent.personne",
        "updated_by.agent.personne"
    ];
    public function getAllAntTypeAntecedents(): \Illuminate\Http\JsonResponse
    {
        try {
            $type_antecedents = AntecedentType::with($this->relations)->get();
            return $this->sendSuccessResponse("Liste des types d'antécédents", $type_antecedents);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getAntTypeAntecedentById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = AntecedentType::with($this->relations)->findOrFail($id);
            return $this->sendSuccessResponse("Detail du type d'antécédent", $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendExceptionResponse($e);
        }
    }

    public function createCategoriePrestation(StoreAnTypeRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = AntecedentType::create(array_merge($request->validated(), [
                "slug" => \Illuminate\Support\Str::slug($request->name),
                "created_by" => auth()->user()->id
            ]));
            return $this->sendSuccessResponse('Type crée avec succes', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategoriePrestation(UpdateAnTypeRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = AntecedentType::findOrFail($id);
            $categoriePrestation->update(array_merge($request->all(), [
                "slug" => \Illuminate\Support\Str::slug($request->name),
                "updated_by" => auth()->user()->id
            ]));
            return $this->sendSuccessResponse('Type modifié avec succes', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategoriePrestation(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = AntecedentType::findOrFail($id);
            $categoriePrestation->delete();
            return $this->sendSuccessResponse($categoriePrestation, 'Type supprimé avec succes');
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
