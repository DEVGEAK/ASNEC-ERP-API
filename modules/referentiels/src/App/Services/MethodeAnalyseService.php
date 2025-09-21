<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Models\MethodeAnalyse;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MethodeAnalyseService
{
    /**
     * Récupère toutes les méthodes d'analyse avec filtres
     */
    public function filterMethodeAnalyses(array $filters): Collection
    {
        $query = MethodeAnalyse::with(['typePrelevements']);

        // Filtre par statut actif
        if (isset($filters['actif'])) {
            if ($filters['actif'] === 'true' || $filters['actif'] === true) {
                $query->actif();
            } elseif ($filters['actif'] === 'false' || $filters['actif'] === false) {
                $query->inactif();
            }
        }

        // Filtre par type d'analyse
        if (!empty($filters['type_analyse'])) {
            $query->byType($filters['type_analyse']);
        }

        // Filtre de recherche
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère toutes les méthodes d'analyse avec pagination
     */
    public function getAllMethodeAnalyses(int $perPage = 15): LengthAwarePaginator
    {
        return MethodeAnalyse::with(['typePrelevements'])->orderBy('libelle')->paginate($perPage);
    }

    /**
     * Récupère une méthode d'analyse par son ID
     */
    public function getMethodeAnalyseById(int $id): MethodeAnalyse
    {
        return MethodeAnalyse::with(['typePrelevements', 'createdBy', 'updatedBy'])->findOrFail($id);
    }

    /**
     * Crée une nouvelle méthode d'analyse
     */
    public function createMethodeAnalyse(array $data): MethodeAnalyse
    {
        return DB::transaction(function () use ($data) {
            $methodeAnalyse = MethodeAnalyse::create([
                'code_methode' => $data['code_methode'],
                'libelle' => $data['libelle'],
                'description' => $data['description'] ?? null,
                'type_analyse' => $data['type_analyse'],
                'duree_analyse_minutes' => $data['duree_analyse_minutes'] ?? null,
                'actif' => $data['actif'] ?? true,
            ]);

            // Associer les types de prélèvement
            if (!empty($data['types']) && is_array($data['types'])) {
                $syncData = [];
                foreach ($data['types'] as $typeId) {
                    $syncData[$typeId] = ['is_active' => true];
                }
                $methodeAnalyse->typePrelevements()->sync($syncData);
            }

            return $methodeAnalyse->load(['typePrelevements']);
        });
    }

    /**
     * Met à jour une méthode d'analyse
     */
    public function updateMethodeAnalyse(array $data, int $id): MethodeAnalyse
    {
        return DB::transaction(function () use ($data, $id) {
            $methodeAnalyse = $this->getMethodeAnalyseById($id);

            $methodeAnalyse->update([
                'code_methode' => $data['code_methode'],
                'libelle' => $data['libelle'],
                'description' => $data['description'] ?? null,
                'type_analyse' => $data['type_analyse'],
                'duree_analyse_minutes' => $data['duree_analyse_minutes'] ?? null,
                'actif' => $data['actif'] ?? true,
            ]);

            // Mettre à jour les types de prélèvement
            if (isset($data['types'])) {
                if (is_array($data['types']) && !empty($data['types'])) {
                    $syncData = [];
                    foreach ($data['types'] as $typeId) {
                        $syncData[$typeId] = ['is_active' => true];
                    }
                    $methodeAnalyse->typePrelevements()->sync($syncData);
                } else {
                    // Si le tableau est vide, détacher tous les types
                    $methodeAnalyse->typePrelevements()->detach();
                }
            }

            return $methodeAnalyse->fresh(['typePrelevements']);
        });
    }

    /**
     * Supprime une méthode d'analyse
     */
    public function deleteMethodeAnalyse(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $methodeAnalyse = $this->getMethodeAnalyseById($id);

            // Détacher les relations avant la suppression
            $methodeAnalyse->typePrelevements()->detach();

            return $methodeAnalyse->delete();
        });
    }

    /**
     * Récupère uniquement les méthodes d'analyse actives
     */
    public function getActiveMethodeAnalyses(): Collection
    {
        return MethodeAnalyse::actif()->with(['typePrelevements'])->orderBy('libelle')->get();
    }

    /**
     * Recherche des méthodes d'analyse selon des critères
     */
    public function searchMethodeAnalyses(array $criteria): Collection
    {
        $query = MethodeAnalyse::with(['typePrelevements']);

        if (!empty($criteria['libelle'])) {
            $query->where('libelle', 'like', '%' . $criteria['libelle'] . '%');
        }

        if (!empty($criteria['code_methode'])) {
            $query->where('code_methode', 'like', '%' . $criteria['code_methode'] . '%');
        }

        if (!empty($criteria['type_analyse'])) {
            $query->byType($criteria['type_analyse']);
        }

        if (isset($criteria['actif'])) {
            if ($criteria['actif']) {
                $query->actif();
            } else {
                $query->inactif();
            }
        }

        return $query->orderBy('libelle')->get();
    }

    /**
     * Récupère les statistiques des méthodes d'analyse
     */
    public function getStatistics(): array
    {
        $total = MethodeAnalyse::count();
        $actives = MethodeAnalyse::actif()->count();
        $inactives = MethodeAnalyse::inactif()->count();

        $byType = MethodeAnalyse::select('type_analyse', DB::raw('count(*) as total'))
            ->groupBy('type_analyse')
            ->get()
            ->pluck('total', 'type_analyse')
            ->toArray();

        return [
            'total' => $total,
            'actives' => $actives,
            'inactives' => $inactives,
            'by_type' => $byType
        ];
    }

    /**
     * Active ou désactive une méthode d'analyse
     */
    public function toggleStatus(int $id): MethodeAnalyse
    {
        $methodeAnalyse = $this->getMethodeAnalyseById($id);
        $methodeAnalyse->actif = !$methodeAnalyse->actif;
        $methodeAnalyse->save();

        return $methodeAnalyse;
    }

    /**
     * Récupère les méthodes d'analyse par type
     */
    public function getMethodeAnalysesByType(string $type): Collection
    {
        return MethodeAnalyse::byType($type)
            ->actif()
            ->with(['typePrelevements'])
            ->orderBy('libelle')
            ->get();
    }

    /**
     * Vérifie si un code méthode existe déjà
     */
    public function codeMethodeExists(string $codeMethode, ?int $excludeId = null): bool
    {
        $query = MethodeAnalyse::where('code_methode', $codeMethode);

        if ($excludeId) {
            $query->where('id_methode', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Récupère les méthodes d'analyse par type de prélèvement
     */
    public function getMethodeAnalysesByTypePrelevement(int $typePrelevementId): Collection
    {
        return MethodeAnalyse::whereHas('typePrelevements', function ($query) use ($typePrelevementId) {
            $query->where('type_prelevements.id', $typePrelevementId);
        })->actif()->with(['typePrelevements'])->orderBy('libelle')->get();
    }

    /**
     * Associe une méthode d'analyse à des types de prélèvement
     */
    public function associateToTypePrelevements(int $methodeAnalyseId, array $typePrelevementIds): MethodeAnalyse
    {
        return DB::transaction(function () use ($methodeAnalyseId, $typePrelevementIds) {
            $methodeAnalyse = $this->getMethodeAnalyseById($methodeAnalyseId);

            $syncData = [];
            foreach ($typePrelevementIds as $typeId) {
                $syncData[$typeId] = ['is_active' => true];
            }

            $methodeAnalyse->typePrelevements()->sync($syncData);

            return $methodeAnalyse->fresh(['typePrelevements']);
        });
    }
}