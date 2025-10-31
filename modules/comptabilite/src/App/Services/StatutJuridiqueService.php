<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IStatutJuridiqueService;
use Asnec\Comptabilite\App\Models\StatutJuridique;
use Illuminate\Support\Facades\DB;

class StatutJuridiqueService implements IStatutJuridiqueService
{
    /**
     * Récupère tous les statuts juridiques avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = StatutJuridique::query();

        // Filtre par recherche (code ou libellé)
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('libelle', 'like', "%{$search}%");
            });
        }

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            $query->where('actif', (bool)$filters['actif']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'libelle';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère un statut juridique par son ID
     */
    public function show(int $id): ?object
    {
        return StatutJuridique::find($id);
    }

    /**
     * Crée un nouveau statut juridique
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            return StatutJuridique::create($data);
        });
    }

    /**
     * Met à jour un statut juridique existant
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $statut = StatutJuridique::findOrFail($id);
            $statut->update($data);
            return $statut->fresh();
        });
    }

    /**
     * Supprime un statut juridique
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $statut = StatutJuridique::findOrFail($id);
            return $statut->delete();
        });
    }

    /**
     * Récupère uniquement les statuts actifs
     */
    public function getActifs(): array
    {
        return StatutJuridique::actif()
            ->orderBy('libelle')
            ->get()
            ->toArray();
    }

    /**
     * Active ou désactive un statut juridique
     */
    public function toggleActif(int $id): object
    {
        return DB::transaction(function () use ($id) {
            $statut = StatutJuridique::findOrFail($id);
            $statut->update(['actif' => !$statut->actif]);
            return $statut->fresh();
        });
    }
}

