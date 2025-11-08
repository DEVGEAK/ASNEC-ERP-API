<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\ITypeTaxeService;
use Asnec\Comptabilite\App\Models\TypeTaxe;
use Illuminate\Support\Facades\DB;

class TypeTaxeService implements ITypeTaxeService
{
    /**
     * Récupère tous les types de taxes avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = TypeTaxe::query();

        // Filtre par recherche (code ou name)
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%");
            });
        }

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            $query->where('actif', (bool)$filters['actif']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'name';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère un type de taxe par son ID
     */
    public function show(int $id): ?object
    {
        return TypeTaxe::find($id);
    }

    /**
     * Crée un nouveau type de taxe
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            return TypeTaxe::create($data);
        });
    }

    /**
     * Met à jour un type de taxe existant
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $typeTaxe = TypeTaxe::findOrFail($id);
            $typeTaxe->update($data);
            return $typeTaxe->fresh();
        });
    }

    /**
     * Supprime un type de taxe
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $typeTaxe = TypeTaxe::findOrFail($id);
            return $typeTaxe->delete();
        });
    }

    /**
     * Récupère uniquement les types actifs
     */
    public function getActifs(): array
    {
        return TypeTaxe::actif()
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive un type de taxe
     */
    public function toggleActif(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $typeTaxe = TypeTaxe::findOrFail($id);
            $typeTaxe->update(['actif' => !$typeTaxe->actif]);
            return $typeTaxe->fresh();
        });
    }
}

