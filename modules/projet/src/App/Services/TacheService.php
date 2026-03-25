<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Interfaces\ITacheService;
use Asnec\Projet\App\Models\Tache;
use Asnec\Projet\App\Models\TacheAssignation;
use Asnec\Projet\App\Models\TacheDependance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class TacheService implements ITacheService
{
    public function lister(int $projetId, array $filtres = []): Collection
    {
        $query = Tache::where('projet_id', $projetId)
            ->racines()
            ->with(['assignations', 'etiquettes', 'sousTaches']);

        if (!empty($filtres['statut'])) {
            $query->parStatut($filtres['statut']);
        }

        if (!empty($filtres['phase_id'])) {
            $query->where('phase_id', $filtres['phase_id']);
        }

        if (!empty($filtres['user_id'])) {
            $query->assigneesA($filtres['user_id']);
        }

        if (!empty($filtres['priorite'])) {
            $query->where('priorite', $filtres['priorite']);
        }

        return $query->orderBy('ordre')->get();
    }

    public function getById(int $id): ?Tache
    {
        return Tache::find($id);
    }

    public function getDetail(int $id): ?Tache
    {
        return Tache::with([
            'phase',
            'parent',
            'sousTaches.assignations',
            'assignations',
            'dependances.predecesseur',
            'commentaires.reponses',
            'fichiers',
            'etiquettes',
        ])->find($id);
    }

    public function creer(array $data): Tache
    {
        // Valider profondeur sous-tâche (max 1 niveau)
        if (!empty($data['parent_tache_id'])) {
            $parent = Tache::findOrFail($data['parent_tache_id']);
            throw_if(
                !is_null($parent->parent_tache_id),
                \InvalidArgumentException::class,
                'La profondeur des sous-tâches est limitée à 1 niveau.'
            );
        }

        // Calcul automatique de l'ordre
        if (!isset($data['ordre'])) {
            $data['ordre'] = Tache::where('projet_id', $data['projet_id'])
                                  ->where('phase_id', $data['phase_id'] ?? null)
                                  ->max('ordre') + 1;
        }

        return Tache::create($data);
    }

    public function modifier(int $id, array $data): Tache
    {
        $tache = Tache::findOrFail($id);

        // Validation sous-tâche si parent_tache_id change
        if (array_key_exists('parent_tache_id', $data) && !is_null($data['parent_tache_id'])) {
            $parent = Tache::findOrFail($data['parent_tache_id']);
            throw_if(
                !is_null($parent->parent_tache_id),
                \InvalidArgumentException::class,
                'La profondeur des sous-tâches est limitée à 1 niveau.'
            );
        }

        unset($data['projet_id']); // immuable après création
        $tache->update($data);

        return $this->getDetail($tache->id);
    }

    public function supprimer(int $id): bool
    {
        $tache = Tache::findOrFail($id);
        return $tache->delete();
    }

    public function changerStatut(int $id, string $statut): Tache
    {
        $tache = Tache::findOrFail($id);

        $data = ['statut' => $statut];

        if ($statut === 'terminee' && is_null($tache->completed_at)) {
            $data['completed_at'] = now();
        } elseif ($statut !== 'terminee') {
            $data['completed_at'] = null;
        }

        $tache->update($data);

        return $tache->fresh();
    }

    public function deplacerVersPhase(int $id, ?int $phaseId): Tache
    {
        $tache = Tache::findOrFail($id);
        $tache->update(['phase_id' => $phaseId]);
        return $tache->fresh();
    }

    // ── Assignations ─────────────────────────────────────────────────────────

    public function assigner(int $tacheId, int $userId, int $assignedBy): TacheAssignation
    {
        return TacheAssignation::firstOrCreate(
            ['tache_id' => $tacheId, 'user_id' => $userId],
            ['assigned_by' => $assignedBy, 'assigned_at' => now()]
        );
    }

    public function desassigner(int $tacheId, int $userId): bool
    {
        return TacheAssignation::where('tache_id', $tacheId)
                               ->where('user_id', $userId)
                               ->delete() > 0;
    }

    // ── Dépendances ───────────────────────────────────────────────────────────

    public function ajouterDependance(int $tacheId, int $predecesseurId, string $type, int $decalageJours): TacheDependance
    {
        throw_if(
            $tacheId === $predecesseurId,
            \InvalidArgumentException::class,
            'Une tâche ne peut pas dépendre d\'elle-même.'
        );

        throw_if(
            $this->detecterCycle($tacheId, $predecesseurId),
            \InvalidArgumentException::class,
            'Dépendance circulaire détectée.'
        );

        return TacheDependance::create([
            'tache_id'              => $tacheId,
            'tache_predecesseur_id' => $predecesseurId,
            'type'                  => $type,
            'decalage_jours'        => $decalageJours,
        ]);
    }

    public function supprimerDependance(int $dependanceId): bool
    {
        return TacheDependance::findOrFail($dependanceId)->delete();
    }

    // ── Détection de cycle (DFS) ──────────────────────────────────────────────

    private function detecterCycle(int $tacheId, int $predecesseurId, array $visites = []): bool
    {
        if ($predecesseurId === $tacheId) {
            return true;
        }

        if (in_array($predecesseurId, $visites)) {
            return false;
        }

        $visites[] = $predecesseurId;

        $predecesseursDePrec = TacheDependance::where('tache_id', $predecesseurId)
            ->pluck('tache_predecesseur_id');

        foreach ($predecesseursDePrec as $precId) {
            if ($this->detecterCycle($tacheId, $precId, $visites)) {
                return true;
            }
        }

        return false;
    }
}
