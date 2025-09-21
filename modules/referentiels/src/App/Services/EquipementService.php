<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\Equipement;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EquipementService
{
    /**
     * Récupère tous les équipements avec filtres
     */
    public function filterEquipements(array $filters): Collection
    {
        $query = Equipement::with(['typeEquipement', 'methodesAnalysesActives']);

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            if ($filters['actif'] === 'true' || $filters['actif'] === true) {
                $query->actif();
            } elseif ($filters['actif'] === 'false' || $filters['actif'] === false) {
                $query->inactif();
            }
        }

        // Filtre par statut
        if (!empty($filters['statut'])) {
            $query->byStatut($filters['statut']);
        }

        // Filtre par type d'équipement
        if (!empty($filters['type_equipement_id'])) {
            $query->byType($filters['type_equipement_id']);
        }

        // Filtre par localisation
        if (!empty($filters['localisation'])) {
            $query->where('localisation', 'like', '%' . $filters['localisation'] . '%');
        }

        // Filtre de recherche
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère tous les équipements avec pagination
     */
    public function getAllEquipements(int $perPage = 15): LengthAwarePaginator
    {
        return Equipement::with(['typeEquipement', 'methodesAnalysesActives'])->orderBy('libelle')->paginate($perPage);
    }

    /**
     * Récupère un équipement par son ID
     */
    public function getEquipementById(int $id): Equipement
    {
        return Equipement::with(['typeEquipement', 'methodesAnalyses', 'createdBy', 'updatedBy'])->findOrFail($id);
    }

    /**
     * Crée un nouvel équipement
     */
    public function createEquipement(array $data): Equipement
    {
        return DB::transaction(function () use ($data) {
            $equipement = Equipement::create([
                'code_equipement' => $data['code_equipement'],
                'libelle' => $data['libelle'],
                'marque' => $data['marque'] ?? null,
                'modele' => $data['modele'] ?? null,
                'numero_serie' => $data['numero_serie'] ?? null,
                'type_equipement_id' => $data['type_equipement_id'],
                'statut' => $data['statut'] ?? 'actif',
                'date_installation' => $data['date_installation'] ?? null,
                'date_derniere_maintenance' => $data['date_derniere_maintenance'] ?? null,
                'date_prochaine_maintenance' => $data['date_prochaine_maintenance'] ?? null,
                'localisation' => $data['localisation'] ?? null,
                'actif' => $data['actif'] ?? true,
            ]);

            // Associer les méthodes d'analyse
            if (!empty($data['methodes']) && is_array($data['methodes'])) {
                $syncData = [];
                foreach ($data['methodes'] as $methodeId) {
                    $syncData[$methodeId] = ['is_active' => true];
                }
                $equipement->methodesAnalyses()->sync($syncData);
            }

            return $equipement->load(['typeEquipement', 'methodesAnalyses']);
        });
    }

    /**
     * Met à jour un équipement
     */
    public function updateEquipement(array $data, int $id): Equipement
    {
        return DB::transaction(function () use ($data, $id) {
            $equipement = $this->getEquipementById($id);

            $equipement->update([
                'code_equipement' => $data['code_equipement'],
                'libelle' => $data['libelle'],
                'marque' => $data['marque'] ?? null,
                'modele' => $data['modele'] ?? null,
                'numero_serie' => $data['numero_serie'] ?? null,
                'type_equipement_id' => $data['type_equipement_id'],
                'statut' => $data['statut'] ?? 'actif',
                'date_installation' => $data['date_installation'] ?? null,
                'date_derniere_maintenance' => $data['date_derniere_maintenance'] ?? null,
                'date_prochaine_maintenance' => $data['date_prochaine_maintenance'] ?? null,
                'localisation' => $data['localisation'] ?? null,
                'actif' => $data['actif'] ?? true,
            ]);

            // Mettre à jour les méthodes d'analyse
            if (isset($data['methodes'])) {
                if (is_array($data['methodes']) && !empty($data['methodes'])) {
                    $syncData = [];
                    foreach ($data['methodes'] as $methodeId) {
                        $syncData[$methodeId] = ['is_active' => true];
                    }
                    $equipement->methodesAnalyses()->sync($syncData);
                } else {
                    // Si le tableau est vide, détacher toutes les méthodes
                    $equipement->methodesAnalyses()->detach();
                }
            }

            return $equipement->fresh(['typeEquipement', 'methodesAnalyses']);
        });
    }

    /**
     * Supprime un équipement
     */
    public function deleteEquipement(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $equipement = $this->getEquipementById($id);

            // Détacher les relations avant la suppression
            $equipement->methodesAnalyses()->detach();

            return $equipement->delete();
        });
    }

    /**
     * Récupère uniquement les équipements actifs
     */
    public function getActiveEquipements(): Collection
    {
        return Equipement::with(['typeEquipement', 'methodesAnalysesActives'])->actif()->orderBy('libelle')->get();
    }

    /**
     * Recherche des équipements
     */
    public function searchEquipements(array $criteria): Collection
    {
        $query = Equipement::with(['typeEquipement', 'methodesAnalysesActives']);

        if (!empty($criteria['libelle'])) {
            $query->where('libelle', 'like', '%' . $criteria['libelle'] . '%');
        }

        if (!empty($criteria['code_equipement'])) {
            $query->where('code_equipement', 'like', '%' . $criteria['code_equipement'] . '%');
        }

        if (!empty($criteria['marque'])) {
            $query->where('marque', 'like', '%' . $criteria['marque'] . '%');
        }

        if (!empty($criteria['statut'])) {
            $query->where('statut', $criteria['statut']);
        }

        if (!empty($criteria['type_equipement_id'])) {
            $query->where('type_equipement_id', $criteria['type_equipement_id']);
        }

        if (isset($criteria['actif'])) {
            $query->where('actif', $criteria['actif']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Compte les équipements par statut
     */
    public function getStatistics(): array
    {
        $total = Equipement::count();
        $actifs = Equipement::actif()->count();
        $inactifs = $total - $actifs;
        $enMaintenance = Equipement::enMaintenance()->count();
        $horsService = Equipement::horsService()->count();
        $maintenanceDue = Equipement::maintenanceDue()->count();

        $parStatut = Equipement::selectRaw('statut, COUNT(*) as count')
            ->groupBy('statut')
            ->pluck('count', 'statut')
            ->toArray();

        $parType = Equipement::withCount(['typeEquipement'])
            ->get()
            ->groupBy('typeEquipement.libelle')
            ->map->count()
            ->toArray();

        return [
            'total' => $total,
            'actifs' => $actifs,
            'inactifs' => $inactifs,
            'en_maintenance' => $enMaintenance,
            'hors_service' => $horsService,
            'maintenance_due' => $maintenanceDue,
            'par_statut' => $parStatut,
            'par_type' => $parType,
            'pourcentage_actifs' => $total > 0 ? round(($actifs / $total) * 100, 2) : 0
        ];
    }

    /**
     * Récupère les équipements par type d'équipement
     */
    public function getEquipementsByType(int $typeEquipementId): Collection
    {
        return Equipement::where('type_equipement_id', $typeEquipementId)
            ->actif()
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Récupère les équipements par méthode d'analyse
     */
    public function getEquipementsByMethodeAnalyse(int $methodeAnalyseId): Collection
    {
        return Equipement::whereHas('methodesAnalyses', function ($query) use ($methodeAnalyseId) {
            $query->where('id_methode', $methodeAnalyseId)
                  ->where('is_active', true);
        })->actif()->orderBy('libelle')->get();
    }

    /**
     * Vérifie si un code équipement existe déjà
     */
    public function codeEquipementExists(string $codeEquipement, ?int $excludeId = null): bool
    {
        $query = Equipement::where('code_equipement', $codeEquipement);

        if ($excludeId) {
            $query->where('id_equipement', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Vérifie si un numéro de série existe déjà
     */
    public function numeroSerieExists(string $numeroSerie, ?int $excludeId = null): bool
    {
        $query = Equipement::where('numero_serie', $numeroSerie);

        if ($excludeId) {
            $query->where('id_equipement', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Active ou désactive un équipement
     */
    public function toggleStatus(int $id): Equipement
    {
        $equipement = $this->getEquipementById($id);
        $equipement->update(['actif' => !$equipement->actif]);

        return $equipement->fresh();
    }

    /**
     * Change le statut d'un équipement
     */
    public function changeStatut(int $id, string $statut): Equipement
    {
        $equipement = $this->getEquipementById($id);
        $equipement->update(['statut' => $statut]);

        return $equipement->fresh();
    }

    /**
     * Planifie une maintenance
     */
    public function planifierMaintenance(int $id, string $dateProchaineMaintenance): Equipement
    {
        $equipement = $this->getEquipementById($id);
        $equipement->update([
            'date_prochaine_maintenance' => $dateProchaineMaintenance,
            'statut' => 'actif'
        ]);

        return $equipement->fresh();
    }

    /**
     * Associe un équipement à des méthodes d'analyse
     */
    public function associateToMethodesAnalyses(int $equipementId, array $methodeAnalyseIds): Equipement
    {
        $equipement = $this->getEquipementById($equipementId);

        $syncData = [];
        foreach ($methodeAnalyseIds as $methodeId) {
            $syncData[$methodeId] = ['is_active' => true];
        }

        $equipement->methodesAnalyses()->sync($syncData);

        return $equipement->load(['methodesAnalyses']);
    }
}
