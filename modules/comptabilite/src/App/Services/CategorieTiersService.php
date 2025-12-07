<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ICategorieTiersService;
use Asnec\Comptabilite\App\Models\CategorieTiers;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CategorieTiersService implements ICategorieTiersService
{
    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllCategorieTiers(int $id = null): mixed
    {
        $categorieTiers = CategorieTiers::query();
        if ($id) {
            return $categorieTiers->findOrFail($id);
        }
        return $categorieTiers->orderBy('id', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createCategorieTiers(array $data): mixed
    {
        // Générer le slug si non fourni
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return CategorieTiers::create($data);
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateCategorieTiers(array $data, int $id): mixed
    {
        $categorieTiers = CategorieTiers::findOrFail($id);
        
        // Générer le slug si le nom change et le slug n'est pas fourni
        if (isset($data['name']) && $data['name'] !== $categorieTiers->name && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $categorieTiers->update($data);
        return $categorieTiers->fresh();
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteCategorieTiers(int $id): bool
    {
        $categorieTiers = CategorieTiers::findOrFail($id);
        return $categorieTiers->delete();
    }

    /**
     * Filtrer les catégories tiers selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterCategorieTiers(array $filters = []): Collection
    {
        try {
            $query = CategorieTiers::query();

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhere('slug', 'LIKE', "%{$search}%");
                });
            }

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->where('name', 'LIKE', "%{$filters['name']}%");
            }

            // Filtrer par statut actif
            if (isset($filters['actif'])) {
                $query->where('actif', filter_var($filters['actif'], FILTER_VALIDATE_BOOLEAN));
            }

            return $query->orderBy('id', 'desc')->get();
        } catch (\Exception $e) {
            Log::error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}

