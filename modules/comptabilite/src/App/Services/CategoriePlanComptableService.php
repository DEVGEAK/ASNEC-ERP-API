<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\ICategoriePlanComptableService;
use Asnec\Comptabilite\App\Models\CategoriePlanComptable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class CategoriePlanComptableService implements ICategoriePlanComptableService
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 'planComptables'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllCategoriePlanComptable(int $id = null): mixed
    {
        $categoriePlanComptable = CategoriePlanComptable::with($this->relations);
        if ($id) {
            return $categoriePlanComptable->findOrFail($id);
        }
        return $categoriePlanComptable->orderBy('id', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createCategoriePlanComptable(array $data): mixed
    {
        return CategoriePlanComptable::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateCategoriePlanComptable(array $data, int $id): mixed
    {
        $categoriePlanComptable = CategoriePlanComptable::findOrFail($id);
        $categoriePlanComptable->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $categoriePlanComptable->fresh($this->relations);
    }

    /**
     * Filtrer les catégories plan comptable selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterCategoriePlanComptable(array $filters = []): Collection
    {
        try {
            $query = CategoriePlanComptable::with($this->relations);

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->byName($filters['name']);
            }

            return $query->orderBy('id', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}

