<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\ArticleInterface;
use Asnec\Referentiels\App\Models\Article;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ArticleService implements ArticleInterface
{
    use AuthUserTrait;

    public $relations = ['categorie', 'created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllArticles(int $id = null): mixed
    {
        $article = Article::with($this->relations);
        if ($id) {
            return $article->findOrFail($id);
        }
        return $article->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createArticle(array $data): mixed
    {
        return Article::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['nom']) ? Str::slug($data['nom']) : null,
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateArticle(array $data, int $id): mixed
    {
        $article = Article::findOrFail($id);
        $article->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['nom']) ? Str::slug($data['nom']) : $article->slug,
        ]));
        return $article;
    }

    /**
     * @param int $categorieId
     * @return Collection
     */
    public function getArticlesByCategory(int $categorieId): Collection
    {
        try {
            return Article::with($this->relations)
                ->where('categorie_id', $categorieId)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $type
     * @return Collection
     */
    public function getArticlesByType(string $type): Collection
    {
        try {
            return Article::with($this->relations)
                ->where('type_usage', $type)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getActiveArticles(): Collection
    {
        try {
            return Article::with($this->relations)
                ->actifs()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les articles selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterArticles(array $filters = []): Collection
    {
        try {
            $query = Article::with($this->relations);

            // Filtrer par statut actif
            if (isset($filters['actif']) && $filters['actif'] !== null) {
                $query->where('actif', (bool)$filters['actif']);
            }

            // Filtrer par statut périssable
            if (isset($filters['perissable']) && $filters['perissable'] !== null) {
                $query->where('perissable', (bool)$filters['perissable']);
            }

            // Filtrer par type d'usage
            if (isset($filters['type_usage']) && !empty($filters['type_usage'])) {
                $query->where('type_usage', $filters['type_usage']);
            }

            // Filtrer par catégorie
            if (isset($filters['categorie_id']) && !empty($filters['categorie_id'])) {
                $query->where('categorie_id', $filters['categorie_id']);
            }

            // Filtrer par stock minimum
            if (isset($filters['stock_faible']) && $filters['stock_faible']) {
                $query->whereRaw('stock_actuel <= stock_minimum');
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('nom', 'LIKE', "%{$search}%")
                      ->orWhere('code_article', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}