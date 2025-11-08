<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\ArticleInterface;
use Asnec\Referentiels\App\Models\Article;
use Asnec\Referentiels\App\Models\Prestation;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ArticleService implements ArticleInterface
{
    use AuthUserTrait;

    public $relations = ['categoriePrestation', 'prestation', 'createdBy', 'updatedBy'];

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
        try {
            return DB::transaction(function () use ($data) {
                // 1. Récupérer la catégorie prestation
                $categoriePrestation = \Asnec\Referentiels\App\Models\CategoriePrestation::findOrFail($data['categorie_prestation_id']);
                
                // 2. Créer la prestation
                $prestationData = [
                    'name' => $data['designation'],
                    'description' => $data['description'] ?? null,
                    'designation_commerciale' => $data['designation_commerciale'] ?? null,
                    'type' => 'ARTICLE',
                    'tag' => $data['tag'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                    'destine_vente' => $data['destine_vente'] ?? false,
                    'acompte_autorise' => $data['acompte_autorise'] ?? true,
                    'categorie_prestation_id' => $data['categorie_prestation_id'],
                    'created_by' => $this->getAuthenticatedUserId(),
                ];
                
                $prestation = Prestation::create($prestationData);

                // 3. Créer l'article avec l'ID de la prestation
                $articleData = array_merge($data, [
                    'prestation_id' => $prestation->id,
                    'created_by' => $this->getAuthenticatedUserId(),
                ]);

                $article = Article::create($articleData);

                return $article->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateArticle(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $article = Article::findOrFail($id);
                
                // 1. Mettre à jour la prestation associée si elle existe
                if ($article->prestation_id && $article->prestation) {
                    $prestationData = [
                        'name' => $data['designation'],
                        'description' => $data['description'] ?? $article->prestation->description,
                        'designation_commerciale' => $data['designation_commerciale'] ?? $article->prestation->designation_commerciale,
                        'is_active' => $data['is_active'] ?? $article->prestation->is_active,
                        'destine_vente' => $data['destine_vente'] ?? $article->prestation->destine_vente,
                        'acompte_autorise' => $data['acompte_autorise'] ?? $article->prestation->acompte_autorise,
                        'updated_by' => $this->getAuthenticatedUserId(),
                    ];
                    
                    // Si la catégorie a changé, mettre à jour categorie_prestation_id
                    if (isset($data['categorie_prestation_id'])) {
                        $prestationData['categorie_prestation_id'] = $data['categorie_prestation_id'];
                    }
                    
                    $article->prestation->update($prestationData);
                }

                // 2. Mettre à jour l'article
                $articleData = array_merge($data, [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                $article->update($articleData);

                return $article->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $categorieId
     * @return Collection
     */
    public function getArticlesByCategory(int $categorieId): Collection
    {
        try {
            return Article::with($this->relations)
                ->where('categorie_prestation_id', $categorieId)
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

    /**
     * Toggle the is_active status of an article
     * @param int $id
     * @return Article
     */
    public function toggleActif(int $id): Article
    {
        try {
            return DB::transaction(function () use ($id) {
                $article = Article::findOrFail($id);
                $article->is_active = !$article->is_active;
                $article->updated_by = $this->getAuthenticatedUserId();
                $article->save();

                // Synchroniser avec la prestation associée
                if ($article->prestation_id && $article->prestation) {
                    $article->prestation->is_active = $article->is_active;
                    $article->prestation->updated_by = $this->getAuthenticatedUserId();
                    $article->prestation->save();
                }

                return $article->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}