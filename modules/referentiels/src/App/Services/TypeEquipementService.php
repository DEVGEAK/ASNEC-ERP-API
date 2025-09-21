<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\TypeEquipement;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TypeEquipementService
{
    /**
     * Récupère tous les types d'équipements avec filtres
     */
    public function filterTypeEquipements(array $filters): Collection
    {
        $query = TypeEquipement::with(['equipementsActifs']);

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
     * Récupère tous les types d'équipements avec pagination
     */
    public function getAllTypeEquipements(int $perPage = 15): LengthAwarePaginator
    {
        return TypeEquipement::with(['equipementsActifs'])->orderBy('libelle')->paginate($perPage);
    }

    /**
     * Récupère un type d'équipement par son ID
     */
    public function getTypeEquipementById(int $id): TypeEquipement
    {
        return TypeEquipement::with(['equipements', 'createdBy', 'updatedBy'])->findOrFail($id);
    }

    /**
     * Crée un nouveau type d'équipement
     */
    public function createTypeEquipement(array $data): TypeEquipement
    {
        return DB::transaction(function () use ($data) {
            return TypeEquipement::create([
                'code_type_equipement' => $data['code_type_equipement'],
                'libelle' => $data['libelle'],
                'actif' => $data['actif'] ?? true,
            ]);
        });
    }

    /**
     * Met à jour un type d'équipement
     */
    public function updateTypeEquipement(array $data, int $id): TypeEquipement
    {
        return DB::transaction(function () use ($data, $id) {
            $typeEquipement = $this->getTypeEquipementById($id);

            $typeEquipement->update([
                'code_type_equipement' => $data['code_type_equipement'],
                'libelle' => $data['libelle'],
                'actif' => $data['actif'] ?? true,
            ]);

            return $typeEquipement->fresh();
        });
    }

    /**
     * Supprime un type d'équipement
     */
    public function deleteTypeEquipement(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $typeEquipement = $this->getTypeEquipementById($id);

            // Vérifier s'il y a des équipements associés
            if ($typeEquipement->equipements()->count() > 0) {
                throw new Exception('Impossible de supprimer ce type d\'équipement car il est associé à des équipements.');
            }

            return $typeEquipement->delete();
        });
    }

    /**
     * Récupère uniquement les types d'équipements actifs
     */
    public function getActiveTypeEquipements(): Collection
    {
        return TypeEquipement::with(['equipementsActifs'])->actif()->orderBy('libelle')->get();
    }

    /**
     * Recherche des types d'équipements
     */
    public function searchTypeEquipements(array $criteria): Collection
    {
        $query = TypeEquipement::with(['equipementsActifs']);

        if (!empty($criteria['libelle'])) {
            $query->where('libelle', 'like', '%' . $criteria['libelle'] . '%');
        }

        if (!empty($criteria['code_type_equipement'])) {
            $query->where('code_type_equipement', 'like', '%' . $criteria['code_type_equipement'] . '%');
        }

        if (isset($criteria['actif'])) {
            $query->where('actif', $criteria['actif']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Compte les types d'équipements par statut
     */
    public function getStatistics(): array
    {
        $total = TypeEquipement::count();
        $actifs = TypeEquipement::actif()->count();
        $inactifs = $total - $actifs;

        // Statistiques des équipements par type
        $equipementsParType = TypeEquipement::withCount(['equipementsActifs as equipements_count'])
            ->get()
            ->pluck('equipements_count', 'libelle')
            ->toArray();

        return [
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'equipements_par_type' => $equipementsParType,
            'pourcentage_actifs' => $total > 0 ? round(($actifs / $total) * 100, 2) : 0
        ];
    }

    /**
     * Vérifie si un code type équipement existe déjà
     */
    public function codeTypeEquipementExists(string $codeTypeEquipement, ?int $excludeId = null): bool
    {
        $query = TypeEquipement::where('code_type_equipement', $codeTypeEquipement);

        if ($excludeId) {
            $query->where('id_type_equipement', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Active ou désactive un type d'équipement
     */
    public function toggleStatus(int $id): TypeEquipement
    {
        $typeEquipement = $this->getTypeEquipementById($id);
        $typeEquipement->update(['actif' => !$typeEquipement->actif]);

        return $typeEquipement->fresh();
    }
}