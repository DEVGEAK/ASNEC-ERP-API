<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\TypePrelevement;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TypePrelevementService
{
    /**
     * Récupère tous les types de prélèvement avec filtres
     */
    public function filterTypePrelevements(array $filters): Collection
    {
        $query = TypePrelevement::query();

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            if ($filters['actif'] === 'true' || $filters['actif'] === true) {
                $query->actif();
            } elseif ($filters['actif'] === 'false' || $filters['actif'] === false) {
                $query->inactif();
            }
        }

        // Filtre de recherche
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère tous les types de prélèvement avec pagination
     */
    public function getAllTypePrelevements(int $perPage = 15): LengthAwarePaginator
    {
        return TypePrelevement::orderBy('libelle')->paginate($perPage);
    }

    /**
     * Récupère un type de prélèvement par son ID
     */
    public function getTypePrelevementById(int $id): TypePrelevement
    {
        return TypePrelevement::with(['createdBy', 'updatedBy'])->findOrFail($id);
    }

    /**
     * Crée un nouveau type de prélèvement
     */
    public function createTypePrelevement(array $data): TypePrelevement
    {
        return TypePrelevement::create([
            'code_type' => $data['code_type'],
            'libelle' => $data['libelle'],
            'description' => $data['description'] ?? null,
            'duree_conservation' => $data['duree_conservation'] ?? null,
            'instructions_prelevement' => $data['instructions_prelevement'] ?? null,
            'actif' => $data['actif'] ?? true,
        ]);
    }

    /**
     * Met à jour un type de prélèvement
     */
    public function updateTypePrelevement(array $data, int $id): TypePrelevement
    {
        $typePrelevement = $this->getTypePrelevementById($id);

        $typePrelevement->update([
            'code_type' => $data['code_type'],
            'libelle' => $data['libelle'],
            'description' => $data['description'] ?? null,
            'duree_conservation' => $data['duree_conservation'] ?? null,
            'instructions_prelevement' => $data['instructions_prelevement'] ?? null,
            'actif' => $data['actif'] ?? true,
        ]);

        return $typePrelevement->fresh();
    }

    /**
     * Supprime un type de prélèvement
     */
    public function deleteTypePrelevement(int $id): bool
    {
        $typePrelevement = $this->getTypePrelevementById($id);
        return $typePrelevement->delete();
    }

    /**
     * Récupère uniquement les types de prélèvement actifs
     */
    public function getActiveTypePrelevements(): Collection
    {
        return TypePrelevement::actif()->orderBy('libelle')->get();
    }

    /**
     * Recherche des types de prélèvement
     */
    public function searchTypePrelevements(array $criteria): Collection
    {
        $query = TypePrelevement::query();

        if (!empty($criteria['libelle'])) {
            $query->where('libelle', 'like', '%' . $criteria['libelle'] . '%');
        }

        if (!empty($criteria['code_type'])) {
            $query->where('code_type', 'like', '%' . $criteria['code_type'] . '%');
        }

        if (isset($criteria['actif'])) {
            $query->where('actif', $criteria['actif']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Compte les types de prélèvement par statut
     */
    public function getStatistics(): array
    {
        $total = TypePrelevement::count();
        $actifs = TypePrelevement::actif()->count();
        $inactifs = $total - $actifs;

        return [
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'pourcentage_actifs' => $total > 0 ? round(($actifs / $total) * 100, 2) : 0
        ];
    }

    /**
     * Vérifie si un code type existe déjà
     */
    public function codeTypeExists(string $codeType, ?int $excludeId = null): bool
    {
        $query = TypePrelevement::where('code_type', $codeType);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Active ou désactive un type de prélèvement
     */
    public function toggleStatus(int $id): TypePrelevement
    {
        $typePrelevement = $this->getTypePrelevementById($id);
        $typePrelevement->update(['actif' => !$typePrelevement->actif]);

        return $typePrelevement->fresh();
    }
}