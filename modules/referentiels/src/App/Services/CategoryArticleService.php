<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\CategoryArticleInterface;
use Asnec\Referentiels\App\Models\CategoryArticle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CategoryArticleService implements CategoryArticleInterface
{
    use AuthUserTrait;

    public $relations = ['articles', 'created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllCategories(int $id = null): mixed
    {
        $category = CategoryArticle::with($this->relations);
        if ($id) {
            return $category->findOrFail($id);
        }
        return $category->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createCategory(array $data): mixed
    {
        return CategoryArticle::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['libelle']) ? Str::slug($data['libelle']) : null,
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateCategory(array $data, int $id): mixed
    {
        $category = CategoryArticle::findOrFail($id);
        $category->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['libelle']) ? Str::slug($data['libelle']) : $category->slug,
        ]));
        return $category;
    }

    /**
     * @return Collection
     */
    public function getActiveCategories(): Collection
    {
        try {
            return CategoryArticle::with($this->relations)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les catégories selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterCategories(array $filters = []): Collection
    {
        try {
            $query = CategoryArticle::with($this->relations);

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('libelle', 'LIKE', "%{$search}%")
                      ->orWhere('code_categorie_article', 'LIKE', "%{$search}%")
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