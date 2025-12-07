<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IEtiquetteTiersService;
use Asnec\Comptabilite\App\Models\EtiquetteTiers;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EtiquetteTiersService implements IEtiquetteTiersService
{
    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllEtiquetteTiers(int $id = null): mixed
    {
        $etiquetteTiers = EtiquetteTiers::query();
        if ($id) {
            return $etiquetteTiers->findOrFail($id);
        }
        return $etiquetteTiers->orderBy('id', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createEtiquetteTiers(array $data): mixed
    {
        // Générer le slug si non fourni
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        return EtiquetteTiers::create($data);
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateEtiquetteTiers(array $data, int $id): mixed
    {
        $etiquetteTiers = EtiquetteTiers::findOrFail($id);
        
        // Générer le slug si le nom change et le slug n'est pas fourni
        if (isset($data['name']) && $data['name'] !== $etiquetteTiers->name && empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $etiquetteTiers->update($data);
        return $etiquetteTiers->fresh();
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteEtiquetteTiers(int $id): bool
    {
        $etiquetteTiers = EtiquetteTiers::findOrFail($id);
        return $etiquetteTiers->delete();
    }

    /**
     * Filtrer les étiquettes tiers selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterEtiquetteTiers(array $filters = []): Collection
    {
        try {
            $query = EtiquetteTiers::query();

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

