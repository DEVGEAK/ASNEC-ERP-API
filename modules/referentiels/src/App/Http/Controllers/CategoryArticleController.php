<?php

namespace Asnec\Referentiels\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Referentiels\App\Http\Request\StoreCategoryArticleRequest;
use Asnec\Referentiels\App\Http\Request\UpdateCategoryArticleRequest;
use Asnec\Referentiels\App\Models\CategoryArticle;
use Asnec\Referentiels\App\Services\CategoryArticleService;
use Exception;
use Illuminate\Http\Request;

class CategoryArticleController extends ApiResponse
{
    protected CategoryArticleService $categoryService;

    public function __construct(CategoryArticleService $categoryService)
    {
        $this->categoryService = $categoryService;
    }
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            $filters = $request->only(['search']);
            $categories = $this->categoryService->filterCategories($filters);
            return $this->sendSuccessResponse("Liste des catégories d'articles", $categories);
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

    public function store(StoreCategoryArticleRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $category = $this->categoryService->createCategory($request->validated());
            return $this->sendSuccessResponse("Catégorie créée", $category);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateCategoryArticleRequest $request, $id): \Illuminate\Http\JsonResponse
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
            $category = CategoryArticle::findOrFail($id);

            if ($category->articles()->count() > 0) {
                return $this->sendErrorResponse(new Exception("Impossible de supprimer cette catégorie car elle contient des articles"));
            }

            $category->deleted_by = auth()->id();
            $category->save();
            $category->delete();

            return $this->sendSuccessResponse("Catégorie d'article supprimée", $category);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}
