<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreCategoryBienServiceRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategoryBienServiceRequest;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Asnec\Referentiels\App\Services\CategoryBienServiceService;
use Exception;
use Illuminate\Http\Request;

class CategoryBienServiceController extends ApiResponse
{
    protected CategoryBienServiceService $categoryService;

    public function __construct(CategoryBienServiceService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['search', 'type', 'parent_id', 'categorie_prestation_id', 'actif']);
            $categories = $this->categoryService->filterCategories($filters);
            return $this->sendSuccessResponse("Liste des catégories de biens et services", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $category = $this->categoryService->getAllCategories($id);
            return $this->sendSuccessResponse("Catégorie trouvée", $category);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreCategoryBienServiceRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $category = $this->categoryService->createCategory($request->validated());
            return $this->sendSuccessResponse("Catégorie créée", $category);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateCategoryBienServiceRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $category = $this->categoryService->updateCategory($request->validated(), $id);
            return $this->sendSuccessResponse("Catégorie modifiée", $category);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            $category = CategoryBienService::findOrFail($id);

            if ($category->articles()->count() > 0) {
                return $this->sendErrorResponse(new Exception("Impossible de supprimer cette catégorie car elle contient des articles"));
            }

            if ($category->children()->count() > 0) {
                return $this->sendErrorResponse(new Exception("Impossible de supprimer cette catégorie car elle a des sous-catégories"));
            }

            $category->deleted_by = auth()->id();
            $category->save();
            $category->delete();

            return $this->sendSuccessResponse("Catégorie de bien/service supprimée", $category);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByType(Request $request, string $type): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = $this->categoryService->getCategoriesByType($type);
            return $this->sendSuccessResponse("Catégories de type $type", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByParent(Request $request, $parentId = null): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = $this->categoryService->getCategoriesByParent($parentId);
            $message = $parentId ? "Sous-catégories" : "Catégories principales";
            return $this->sendSuccessResponse($message, $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByPrestation(Request $request, int $prestationId): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = $this->categoryService->getCategoriesByPrestation($prestationId);
            return $this->sendSuccessResponse("Catégories liées à la prestation", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActive(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $categories = $this->categoryService->getActiveCategories();
            return $this->sendSuccessResponse("Catégories actives", $categories);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}