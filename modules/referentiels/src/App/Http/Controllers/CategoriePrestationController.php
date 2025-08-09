<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use App\Http\Controllers\Controller;
use Asnec\Referentiels\App\Http\Request\StoreCategoriePrestationRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategoryPrestationRequest;
use Asnec\Referentiels\App\Models\CategoriePrestation;
use Illuminate\Http\Request;

class CategoriePrestationController extends ApiResponse
{
    public function getAllCategoriePrestations(): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestations = CategoriePrestation::with('prestations.current_tarification')->get();
            return $this->sendSuccessResponse('Liste des categories prestations', $categoriePrestations);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCategoriePrestationById(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::with('prestations')->findOrFail($id);
            return $this->sendSuccessResponse('Detail de la categorie prestation', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createCategoriePrestation(StoreCategoriePrestationRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::create(array_merge($request->validated(), [
                "slug" => \Illuminate\Support\Str::slug($request->name),
                "created_by" => auth()->user()->id
            ]));
            return $this->sendSuccessResponse('Categorie prestation cree avec succes', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategoriePrestation(UpdateCategoryPrestationRequest $request, int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::findOrFail($id);
            $categoriePrestation->update(array_merge($request->all(), [
                "slug" => \Illuminate\Support\Str::slug($request->name),
                "updated_by" => auth()->user()->id
            ]));
            return $this->sendSuccessResponse('Categorie prestation modifie avec succes', $categoriePrestation);
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategoriePrestation(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoriePrestation = CategoriePrestation::findOrFail($id);
            $categoriePrestation->delete();
            return $this->sendSuccessResponse($categoriePrestation, 'Categorie prestation supprime avec succes');
        } catch (\Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
