<?php

namespace Asnec\Comptabilite\App\Http\Controllers;

use App\Http\Controllers\ApiResponse;
use Asnec\Comptabilite\App\Http\Requests\StoreArticleRequest;
use Asnec\Comptabilite\App\Http\Requests\UpdateArticleRequest;
use Asnec\Comptabilite\App\Services\ArticleService;
use Asnec\Comptabilite\App\Models\Article;
use Asnec\Stocks\App\Services\PrestationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArticleController extends ApiResponse
{
    protected ArticleService $articleService;
    protected PrestationService $prestationService;

    public function __construct(ArticleService $articleService, PrestationService $prestationService)
    {
        $this->articleService = $articleService;
        $this->prestationService = $prestationService;
    }
    
    public function index(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            // Retourner les prestations de type ARTICLE uniquement via PrestationService
            $prestations = $this->prestationService->getPrestationsByTypeArticle();
            
            return $this->sendSuccessResponse("Prestations de type ARTICLE", $prestations);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function show($id): \Illuminate\Http\JsonResponse
    {
        try {
            $article = $this->articleService->getAllArticles($id);
            return $this->sendSuccessResponse("Article trouvé", $article);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function store(StoreArticleRequest $request): \Illuminate\Http\JsonResponse
    {
        try {
            $article = $this->articleService->createArticle($request->validated());
            return $this->sendSuccessResponse("Article créé", $article);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function update(UpdateArticleRequest $request, $id): \Illuminate\Http\JsonResponse
    {
        try {
            $article = $this->articleService->updateArticle($request->validated(), $id);
            return $this->sendSuccessResponse("Article modifié", $article);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function destroy($id): \Illuminate\Http\JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $article = Article::findOrFail($id);

                // Supprimer la prestation associée si elle existe
                if ($article->prestation_id && $article->prestation) {
                    $article->prestation->deleted_by = auth()->id();
                    $article->prestation->save();
                    $article->prestation->delete();
                }

                // Supprimer l'article
                $article->deleted_by = auth()->id();
                $article->save();
                $article->delete();

                return $this->sendSuccessResponse("Article supprimé avec succès", $article);
            });
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByCategory($categoryId): \Illuminate\Http\JsonResponse
    {
        try {
            $articles = $this->articleService->getArticlesByCategory($categoryId);
            return $this->sendSuccessResponse("Articles par catégorie", $articles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getByTypeUsage($typeUsage): \Illuminate\Http\JsonResponse
    {
        try {
            $articles = $this->articleService->getArticlesByType($typeUsage);
            return $this->sendSuccessResponse("Articles par type", $articles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    public function getActiveArticles(): \Illuminate\Http\JsonResponse
    {
        try {
            $articles = $this->articleService->getActiveArticles();
            return $this->sendSuccessResponse("Articles actifs", $articles);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }

    /**
     * Toggle the is_active status of an article
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleActif(int $id): \Illuminate\Http\JsonResponse
    {
        try {
            $article = $this->articleService->toggleActif($id);
            $status = $article->is_active ? 'activé' : 'désactivé';
            return $this->sendSuccessResponse("Article $status avec succès", $article);
        } catch (Exception $e) {
            return $this->sendErrorResponse($e);
        }
    }
}

