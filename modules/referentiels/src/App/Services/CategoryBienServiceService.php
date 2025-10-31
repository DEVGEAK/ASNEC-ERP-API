<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\CategoryBienServiceInterface;
use Asnec\Referentiels\App\Models\CategoryBienService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class CategoryBienServiceService implements CategoryBienServiceInterface
{
    use AuthUserTrait;

    public $relations = ['parent', 'children',
     'categoriePrestation'=>[
        'comptePlanComptableVente',
        'comptePlanComptableAchat',
        'tauxTvaVente',
        'tauxTvaAchat',
     ], 
    'articles', 'createdBy', 'updatedBy'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllCategories(int $id = null): mixed
    {
        $category = CategoryBienService::with($this->relations);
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
        return CategoryBienService::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateCategory(array $data, int $id): mixed
    {
        $category = CategoryBienService::findOrFail($id);
        $category->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $category;
    }

    /**
     * @return Collection
     */
    public function getActiveCategories(): Collection
    {
        try {
            return CategoryBienService::with($this->relations)
                ->where('actif', true)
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
    public function getCategoriesByType(string $type): Collection
    {
        try {
            return CategoryBienService::with($this->relations)
                ->where('type', $type)
                ->where('actif', true)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int|null $parentId
     * @return Collection
     */
    public function getCategoriesByParent(int $parentId = null): Collection
    {
        try {
            $query = CategoryBienService::with($this->relations)
                ->where('actif', true);
            
            if ($parentId === null) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
            
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $prestationId
     * @return Collection
     */
    public function getCategoriesByPrestation(int $prestationId): Collection
    {
        try {
            return CategoryBienService::with($this->relations)
                ->where('categorie_prestation_id', $prestationId)
                ->where('actif', true)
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
            $query = CategoryBienService::with($this->relations);

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('libelle', 'LIKE', "%{$search}%")
                      ->orWhere('code_categories_bien_service', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Filtrer par type
            if (isset($filters['type']) && !empty($filters['type'])) {
                $query->where('type', $filters['type']);
            }

            // Filtrer par parent
            if (isset($filters['parent_id'])) {
                if ($filters['parent_id'] === null || $filters['parent_id'] === 'null') {
                    $query->whereNull('parent_id');
                } else {
                    $query->where('parent_id', $filters['parent_id']);
                }
            }

            // Filtrer par catégorie prestation
            if (isset($filters['categorie_prestation_id']) && !empty($filters['categorie_prestation_id'])) {
                $query->where('categorie_prestation_id', $filters['categorie_prestation_id']);
            }

            // Filtrer par statut actif
            if (isset($filters['actif'])) {
                $query->where('actif', $filters['actif']);
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}