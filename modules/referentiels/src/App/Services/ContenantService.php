<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\Contenant;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ContenantService
{
    /**
     * Récupère tous les contenants avec filtres
     */
    public function filterContenants(array $filters): Collection
    {
        $query = Contenant::with(['typePrelevementsActifs']);

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            if ($filters['actif'] === 'true' || $filters['actif'] === true) {
                $query->actif();
            } elseif ($filters['actif'] === 'false' || $filters['actif'] === false) {
                $query->inactif();
            }
        }

        // Filtre par type de contenant
        if (!empty($filters['type_contenant'])) {
            $query->byType($filters['type_contenant']);
        }

        // Filtre par matériau
        if (!empty($filters['materiau'])) {
            $query->byMateriau($filters['materiau']);
        }

        // Filtre par stérilisation
        if (isset($filters['sterilise'])) {
            $query->sterilise($filters['sterilise']);
        }

        // Filtre de recherche
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère tous les contenants avec pagination
     */
    public function getAllContenants(int $perPage = 15): LengthAwarePaginator
    {
        return Contenant::with(['typePrelevementsActifs'])->orderBy('libelle')->paginate($perPage);
    }

    /**
     * Récupère un contenant par son ID
     */
    public function getContenantById(int $id): Contenant
    {
        return Contenant::with(['typePrelevements', 'createdBy', 'updatedBy'])->findOrFail($id);
    }

    /**
     * Crée un nouveau contenant
     */
    public function createContenant(array $data): Contenant
    {
        return DB::transaction(function () use ($data) {
            $contenant = Contenant::create([
                'code_contenant' => $data['code_contenant'],
                'libelle' => $data['libelle'],
                'type_contenant' => $data['type_contenant'],
                'volume_ml' => $data['volume_ml'] ?? null,
                'couleur_bouchon' => $data['couleur_bouchon'] ?? null,
                'additif' => $data['additif'] ?? null,
                'materiau' => $data['materiau'],
                'sterilise' => $data['sterilise'] ?? false,
                'actif' => $data['actif'] ?? true,
            ]);

            // Associer les types de prélèvement
            if (!empty($data['types']) && is_array($data['types'])) {
                $syncData = [];
                foreach ($data['types'] as $typeId) {
                    $syncData[$typeId] = ['is_active' => true];
                }
                $contenant->typePrelevements()->sync($syncData);
            }

            return $contenant->load(['typePrelevements']);
        });
    }

    /**
     * Met à jour un contenant
     */
    public function updateContenant(array $data, int $id): Contenant
    {
        return DB::transaction(function () use ($data, $id) {
            $contenant = $this->getContenantById($id);

            $contenant->update([
                'code_contenant' => $data['code_contenant'],
                'libelle' => $data['libelle'],
                'type_contenant' => $data['type_contenant'],
                'volume_ml' => $data['volume_ml'] ?? null,
                'couleur_bouchon' => $data['couleur_bouchon'] ?? null,
                'additif' => $data['additif'] ?? null,
                'materiau' => $data['materiau'],
                'sterilise' => $data['sterilise'] ?? false,
                'actif' => $data['actif'] ?? true,
            ]);

            // Mettre à jour les types de prélèvement
            if (isset($data['types'])) {
                if (is_array($data['types']) && !empty($data['types'])) {
                    $syncData = [];
                    foreach ($data['types'] as $typeId) {
                        $syncData[$typeId] = ['is_active' => true];
                    }
                    $contenant->typePrelevements()->sync($syncData);
                } else {
                    // Si le tableau est vide, détacher tous les types
                    $contenant->typePrelevements()->detach();
                }
            }

            return $contenant->fresh(['typePrelevements']);
        });
    }

    /**
     * Supprime un contenant
     */
    public function deleteContenant(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $contenant = $this->getContenantById($id);

            // Détacher les relations avant la suppression
            $contenant->typePrelevements()->detach();

            return $contenant->delete();
        });
    }

    /**
     * Récupère uniquement les contenants actifs
     */
    public function getActiveContenants(): Collection
    {
        return Contenant::with(['typePrelevementsActifs'])->actif()->orderBy('libelle')->get();
    }

    /**
     * Recherche des contenants
     */
    public function searchContenants(array $criteria): Collection
    {
        $query = Contenant::with(['typePrelevementsActifs']);

        if (!empty($criteria['libelle'])) {
            $query->where('libelle', 'like', '%' . $criteria['libelle'] . '%');
        }

        if (!empty($criteria['code_contenant'])) {
            $query->where('code_contenant', 'like', '%' . $criteria['code_contenant'] . '%');
        }

        if (!empty($criteria['type_contenant'])) {
            $query->where('type_contenant', $criteria['type_contenant']);
        }

        if (isset($criteria['actif'])) {
            $query->where('actif', $criteria['actif']);
        }

        if (isset($criteria['sterilise'])) {
            $query->where('sterilise', $criteria['sterilise']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Compte les contenants par statut
     */
    public function getStatistics(): array
    {
        $total = Contenant::count();
        $actifs = Contenant::actif()->count();
        $inactifs = $total - $actifs;
        $sterilises = Contenant::sterilise(true)->count();

        $parType = Contenant::selectRaw('type_contenant, COUNT(*) as count')
            ->groupBy('type_contenant')
            ->pluck('count', 'type_contenant')
            ->toArray();

        return [
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'sterilises' => $sterilises,
            'par_type' => $parType,
            'pourcentage_actifs' => $total > 0 ? round(($actifs / $total) * 100, 2) : 0
        ];
    }

    /**
     * Récupère les contenants par type de prélèvement
     */
    public function getContenantsByTypePrelevement(int $typePrelevementId): Collection
    {
        return Contenant::whereHas('typePrelevements', function ($query) use ($typePrelevementId) {
            $query->where('id_type_prelevement', $typePrelevementId)
                  ->where('is_active', true);
        })->actif()->orderBy('libelle')->get();
    }

    /**
     * Vérifie si un code contenant existe déjà
     */
    public function codeContenantExists(string $codeContenant, ?int $excludeId = null): bool
    {
        $query = Contenant::where('code_contenant', $codeContenant);

        if ($excludeId) {
            $query->where('id_contenant', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Active ou désactive un contenant
     */
    public function toggleStatus(int $id): Contenant
    {
        $contenant = $this->getContenantById($id);
        $contenant->update(['actif' => !$contenant->actif]);

        return $contenant->fresh();
    }

    /**
     * Associe un contenant à des types de prélèvement
     */
    public function associateToTypePrelevements(int $contenantId, array $typePrelevementIds): Contenant
    {
        $contenant = $this->getContenantById($contenantId);

        $syncData = [];
        foreach ($typePrelevementIds as $typeId) {
            $syncData[$typeId] = ['is_active' => true];
        }

        $contenant->typePrelevements()->sync($syncData);

        return $contenant->load(['typePrelevements']);
    }
}