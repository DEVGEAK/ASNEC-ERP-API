<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\app\Models\CategoryDepartment;
use Exception;
use Illuminate\Http\Request;

class CategoryDepartmentController extends ApiResponse
{
    public function getAllCategoryDepartments(): \Illuminate\Http\JsonResponse
    {
        try {
            $categoryDepartments = CategoryDepartment::with("departments")->get();
            return $this->sendSuccessResponse("Liste des catégories de départements", $categoryDepartments);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getCategoryDepartmentWithDepartments($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoryDepartment = CategoryDepartment::with('departments')->find($id);
            if (!$categoryDepartment) {
                return $this->sendErrorResponse("Catégorie de département non trouvée", null, 404);
            }
            return $this->sendSuccessResponse("Catégorie de département trouvée", $categoryDepartment);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function createCategoryDepartment(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            "name" => "required|unique:category_departments",
            "description" => "required"
        ]);
        try {
            $categoryDepartment = CategoryDepartment::create($validated);
            return $this->sendSuccessResponse("Catégorie de département créée", $categoryDepartment);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function updateCategoryDepartment($id, Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            "name" => "required|unique:category_departments,name," . $id,
            "description" => "required"
        ]);
        try {
            $categoryDepartment = CategoryDepartment::find($id);
            if (!$categoryDepartment) {
                return $this->sendErrorResponse("Catégorie de département non trouvée", null, 404);
            }
            $categoryDepartment->update($validated);
            return $this->sendSuccessResponse("Catégorie de département modifiée", $categoryDepartment);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function deleteCategoryDepartment($id): \Illuminate\Http\JsonResponse
    {
        try {
            $categoryDepartment = CategoryDepartment::find($id);
            if (!$categoryDepartment) {
                return $this->sendErrorResponse("Catégorie de département non trouvée", null, 404);
            }
            $categoryDepartment->delete();
            return $this->sendSuccessResponse("Catégorie de département supprimée", null);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
