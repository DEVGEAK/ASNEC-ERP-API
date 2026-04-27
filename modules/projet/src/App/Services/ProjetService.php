<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Interfaces\IProjetService;
use Asnec\Projet\App\Models\Projet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjetService implements IProjetService
{
    public function __construct(
        protected PhaseService        $phaseService,
        protected TacheService        $tacheService,
        protected JalonService        $jalonService,
        protected ProjetEquipeService $projetEquipeService,
    ) {}

    // ── Liste & détail ────────────────────────────────────────────────────────

    public function lister(int $entrepriseId, array $filtres = []): Collection
    {
        $query = Projet::parEntreprise($entrepriseId)
            ->projetsRacine()
            ->with(['membres', 'phases']);

        if (!empty($filtres['statut'])) {
            $query->where('statut', $filtres['statut']);
        }

        if (!empty($filtres['exclude_statuts']) && is_array($filtres['exclude_statuts'])) {
            $query->whereNotIn('statut', $filtres['exclude_statuts']);
        }

        if (!empty($filtres['priorite'])) {
            $query->where('priorite', $filtres['priorite']);
        }

        if (!empty($filtres['search'])) {
            $query->where(function ($q) use ($filtres) {
                $q->where('nom', 'like', '%' . $filtres['search'] . '%')
                  ->orWhere('code', 'like', '%' . $filtres['search'] . '%');
            });
        }

        return $query->orderByDesc('created_at')->get();
    }

    public function getById(int $id): ?Projet
    {
        return Projet::find($id);
    }

    public function getDetail(int $id): ?Projet
    {
        return Projet::with([
            'membres',
            'feuillesDeRoute',
            'phases.taches.assignations',
            'phases.jalons',
            'etiquettes',
            'projetEquipeAgents.equipe',
            'projetEquipeAgents.agent.personne',
        ])->find($id);
    }

    public function getFeuillesDeRoute(int $projetId): Collection
    {
        return Projet::feuillesDeRoute()
            ->where('parent_id', $projetId)
            ->with(['phases.taches', 'phases.jalons'])
            ->orderBy('created_at')
            ->get();
    }

    // ── Création en cascade ───────────────────────────────────────────────────

    public function creer(array $data): Projet
    {
        return DB::transaction(function () use ($data) {
            // Extraction des sous-données optionnelles
            $membres    = $data['membres']    ?? [];
            $phases     = $data['phases']     ?? [];
            $equipes    = $data['equipes']    ?? [];
            unset($data['membres'], $data['phases'], $data['equipes']);

            // Génération du code si absent
            if (empty($data['code'])) {
                $data['code'] = $this->genererCode($data['entreprise_id'], $data['type'] ?? 'projet');
            }

            // Validation : feuille de route → parent_id obligatoire
            if (($data['type'] ?? 'projet') === 'feuille_route') {
                throw_if(empty($data['parent_id']), \InvalidArgumentException::class, 'parent_id obligatoire pour une feuille de route.');
            } else {
                $data['parent_id'] = null;
            }

            $projet = Projet::create($data);

            // Équipes
            if (!empty($equipes)) {
                $this->projetEquipeService->syncEquipes($projet->id, $equipes);
            }

            // Membres
            foreach ($membres as $membre) {
                $projet->membres()->create($membre);
            }

            // Phases (avec jalons et tâches imbriquées)
            foreach ($phases as $index => $phaseData) {
                $jalons = $phaseData['jalons'] ?? [];
                $taches = $phaseData['taches'] ?? [];
                unset($phaseData['jalons'], $phaseData['taches']);

                $phaseData['projet_id'] = $projet->id;
                $phaseData['ordre']     = $phaseData['ordre'] ?? ($index + 1);
                $phase = $this->phaseService->creer($phaseData);

                foreach ($jalons as $jalonData) {
                    $jalonData['projet_id'] = $projet->id;
                    $jalonData['phase_id']  = $phase->id;
                    $this->jalonService->creer($jalonData);
                }

                foreach ($taches as $tacheData) {
                    $assignations  = $tacheData['assignations']  ?? [];
                    $dependances   = $tacheData['dependances']   ?? [];
                    $fichiers      = $tacheData['fichiers']      ?? [];
                    unset($tacheData['assignations'], $tacheData['dependances'], $tacheData['fichiers']);

                    $tacheData['projet_id'] = $projet->id;
                    $tacheData['phase_id']  = $phase->id;
                    $tache = $this->tacheService->creer($tacheData);

                    foreach ($assignations as $assignation) {
                        $this->tacheService->assigner($tache->id, $assignation['user_id'], $data['created_by']);
                    }

                    foreach ($dependances as $dep) {
                        $this->tacheService->ajouterDependance(
                            $tache->id,
                            $dep['tache_predecesseur_id'],
                            $dep['type'] ?? 'finish_to_start',
                            $dep['decalage_jours'] ?? 0
                        );
                    }
                }
            }

            return $this->getDetail($projet->id);
        });
    }

    // ── Modification ──────────────────────────────────────────────────────────

    public function modifier(int $id, array $data): Projet
    {
        return DB::transaction(function () use ($id, $data) {
            $projet = Projet::findOrFail($id);

            // Équipes (sync si fourni)
            if (array_key_exists('equipes', $data)) {
                $equipes = $data['equipes'] ?? [];
                $this->projetEquipeService->syncEquipes($projet->id, $equipes);
                unset($data['equipes']);
            }

            // Empêcher le changement de type
            unset($data['type'], $data['code'], $data['entreprise_id']);

            $projet->update($data);

            return $this->getDetail($projet->id);
        });
    }

    // ── Suppression ───────────────────────────────────────────────────────────

    public function supprimer(int $id): bool
    {
        $projet = Projet::findOrFail($id);
        return $projet->delete();
    }

    // ── Archivage ─────────────────────────────────────────────────────────────

    public function archiver(int $id): Projet
    {
        $projet = Projet::findOrFail($id);
        $projet->update(['archived_at' => now()]);
        return $projet->fresh();
    }

    public function restaurer(int $id): Projet
    {
        $projet = Projet::findOrFail($id);
        $projet->update(['archived_at' => null]);
        return $projet->fresh();
    }

    // ── Avancement ────────────────────────────────────────────────────────────

    public function recalculerAvancement(int $id): Projet
    {
        $projet = Projet::with('taches')->findOrFail($id);

        $total    = $projet->taches->count();
        $termines = $projet->taches->where('statut', 'terminee')->count();

        $avancement = $total > 0 ? (int) round(($termines / $total) * 100) : 0;
        $projet->update(['avancement' => $avancement]);

        return $projet->fresh();
    }

    // ── Helpers privés ────────────────────────────────────────────────────────

    private function genererCode(int $entrepriseId, string $type): string
    {
        $prefix = $type === 'feuille_route' ? 'FDR' : 'PROJ';
        $annee  = now()->year;
        $count  = Projet::parEntreprise($entrepriseId)
                        ->where('type', $type)
                        ->whereYear('created_at', $annee)
                        ->count() + 1;

        return sprintf('%s-%d-%03d', $prefix, $annee, $count);
    }
}
