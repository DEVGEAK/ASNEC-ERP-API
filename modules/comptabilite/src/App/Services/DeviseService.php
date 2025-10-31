<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IDeviseService;
use Asnec\Comptabilite\App\Models\Devise;
use Illuminate\Support\Facades\DB;

class DeviseService implements IDeviseService
{
    /**
     * Récupère toutes les devises avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = Devise::query();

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
     * Récupère une devise par son ID
     */
    public function show(int $id): ?object
    {
        return Devise::find($id);
    }

    /**
     * Crée une nouvelle devise
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            return Devise::create($data);
        });
    }

    /**
     * Met à jour une devise existante
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $devise = Devise::findOrFail($id);
            $devise->update($data);
            return $devise->fresh();
        });
    }

    /**
     * Supprime une devise
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $devise = Devise::findOrFail($id);
            return $devise->delete();
        });
    }

    /**
     * Récupère uniquement les devises actives
     */
    public function getActives(): array
    {
        return Devise::actif()
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive une devise
     */
    public function toggleActif(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $devise = Devise::findOrFail($id);
            $devise->update(['actif' => !$devise->actif]);
            return $devise->fresh();
        });
    }
}

