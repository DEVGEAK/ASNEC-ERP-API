<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Models\Projet;
use Asnec\Projet\App\Models\ProjetEquipeAgent;
use Illuminate\Support\Facades\DB;

class ProjetEquipeService
{
    // ── Niveau Projet ──────────────────────────────────────────────────────────

    /**
     * Retourne les équipes du projet (tache_id IS NULL), groupées par équipe avec leurs agents.
     */
    public function getEquipes(int $projetId): array
    {
        $rows = ProjetEquipeAgent::with(['equipe', 'agent.personne'])
            ->where('projet_id', $projetId)
            ->whereNull('tache_id')
            ->get();

        return $this->grouper($rows);
    }

    /**
     * Assigne une équipe à un projet avec ses agents optionnels.
     */
    public function assignerEquipe(int $projetId, int $equipeId, array $agents = []): array
    {
        DB::beginTransaction();
        try {
            Projet::findOrFail($projetId);

            if (empty($agents)) {
                ProjetEquipeAgent::firstOrCreate([
                    'projet_id' => $projetId,
                    'tache_id'  => null,
                    'equipe_id' => $equipeId,
                    'agent_id'  => null,
                ]);
            } else {
                ProjetEquipeAgent::where('projet_id', $projetId)
                    ->whereNull('tache_id')
                    ->where('equipe_id', $equipeId)
                    ->whereNull('agent_id')
                    ->delete();

                foreach ($agents as $agentData) {
                    ProjetEquipeAgent::updateOrCreate(
                        [
                            'projet_id' => $projetId,
                            'tache_id'  => null,
                            'equipe_id' => $equipeId,
                            'agent_id'  => $agentData['agent_id'],
                        ],
                        [
                            'role_projet'   => $agentData['role_projet']   ?? null,
                            'qualification' => $agentData['qualification'] ?? null,
                            'description'   => $agentData['description']   ?? null,
                            'statut'        => $agentData['statut']        ?? 'actif',
                        ]
                    );
                }
            }

            DB::commit();
            return $this->getEquipes($projetId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Retire une équipe entière (tache_id IS NULL) d'un projet.
     */
    public function retirerEquipe(int $projetId, int $equipeId): array
    {
        ProjetEquipeAgent::where('projet_id', $projetId)
            ->whereNull('tache_id')
            ->where('equipe_id', $equipeId)
            ->delete();

        return $this->getEquipes($projetId);
    }

    /**
     * Synchronise toutes les équipes du projet (tache_id IS NULL).
     */
    public function syncEquipes(int $projetId, array $equipes): array
    {
        DB::beginTransaction();
        try {
            Projet::findOrFail($projetId);

            ProjetEquipeAgent::where('projet_id', $projetId)->whereNull('tache_id')->delete();

            foreach ($equipes as $equipeData) {
                $equipeId = $equipeData['equipe_id'];
                $agents   = $equipeData['agents'] ?? [];

                if (empty($agents)) {
                    ProjetEquipeAgent::create([
                        'projet_id'   => $projetId,
                        'tache_id'    => null,
                        'equipe_id'   => $equipeId,
                        'agent_id'    => null,
                        'role_projet' => $equipeData['role_projet'] ?? null,
                    ]);
                } else {
                    foreach ($agents as $agentData) {
                        ProjetEquipeAgent::create([
                            'projet_id'     => $projetId,
                            'tache_id'      => null,
                            'equipe_id'     => $equipeId,
                            'agent_id'      => $agentData['agent_id'],
                            'role_projet'   => $agentData['role_projet']   ?? null,
                            'qualification' => $agentData['qualification'] ?? null,
                            'description'   => $agentData['description']   ?? null,
                            'statut'        => $agentData['statut']        ?? 'actif',
                        ]);
                    }
                }
            }

            DB::commit();
            return $this->getEquipes($projetId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Met à jour les informations d'un agent au niveau projet.
     */
    public function updateAgent(int $projetId, int $equipeId, int $agentId, array $data): array
    {
        ProjetEquipeAgent::updateOrCreate(
            [
                'projet_id' => $projetId,
                'tache_id'  => null,
                'equipe_id' => $equipeId,
                'agent_id'  => $agentId,
            ],
            array_merge(['statut' => 'actif'], $data)
        );

        return $this->getEquipes($projetId);
    }

    /**
     * Retire un agent individuel au niveau projet.
     */
    public function retirerAgent(int $projetId, int $equipeId, int $agentId): array
    {
        ProjetEquipeAgent::where('projet_id', $projetId)
            ->whereNull('tache_id')
            ->where('equipe_id', $equipeId)
            ->where('agent_id', $agentId)
            ->delete();

        return $this->getEquipes($projetId);
    }

    // ── Niveau Tâche ───────────────────────────────────────────────────────────

    /**
     * Retourne les équipes d'une tâche, groupées par équipe avec leurs agents.
     */
    public function getEquipesTache(int $tacheId, int $projetId): array
    {
        $rows = ProjetEquipeAgent::with(['equipe', 'agent.personne'])
            ->where('tache_id', $tacheId)
            ->where('projet_id', $projetId)
            ->get();

        return $this->grouper($rows);
    }

    /**
     * Assigne une équipe à une tâche avec ses agents optionnels.
     */
    public function assignerEquipeTache(int $tacheId, int $projetId, int $equipeId, array $agents = []): array
    {
        DB::beginTransaction();
        try {
            if (empty($agents)) {
                ProjetEquipeAgent::firstOrCreate([
                    'projet_id' => $projetId,
                    'tache_id'  => $tacheId,
                    'equipe_id' => $equipeId,
                    'agent_id'  => null,
                ]);
            } else {
                ProjetEquipeAgent::where('tache_id', $tacheId)
                    ->where('equipe_id', $equipeId)
                    ->whereNull('agent_id')
                    ->delete();

                foreach ($agents as $agentData) {
                    ProjetEquipeAgent::updateOrCreate(
                        [
                            'tache_id'  => $tacheId,
                            'projet_id' => $projetId,
                            'equipe_id' => $equipeId,
                            'agent_id'  => $agentData['agent_id'],
                        ],
                        [
                            'role_projet'   => $agentData['role_projet']   ?? null,
                            'qualification' => $agentData['qualification'] ?? null,
                            'description'   => $agentData['description']   ?? null,
                            'statut'        => $agentData['statut']        ?? 'actif',
                        ]
                    );
                }
            }

            DB::commit();
            return $this->getEquipesTache($tacheId, $projetId);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Retire une équipe entière d'une tâche.
     */
    public function retirerEquipeTache(int $tacheId, int $equipeId): array
    {
        $projetId = ProjetEquipeAgent::where('tache_id', $tacheId)->value('projet_id');

        ProjetEquipeAgent::where('tache_id', $tacheId)
            ->where('equipe_id', $equipeId)
            ->delete();

        return $projetId ? $this->getEquipesTache($tacheId, $projetId) : [];
    }

    /**
     * Met à jour les informations d'un agent au niveau tâche.
     */
    public function updateAgentTache(int $tacheId, int $equipeId, int $agentId, array $data): array
    {
        $tache = \Asnec\Projet\App\Models\Tache::findOrFail($tacheId);

        ProjetEquipeAgent::updateOrCreate(
            [
                'tache_id'  => $tacheId,
                'projet_id' => $tache->projet_id,
                'equipe_id' => $equipeId,
                'agent_id'  => $agentId,
            ],
            array_merge(['statut' => 'actif'], $data)
        );

        return $this->getEquipesTache($tacheId, $tache->projet_id);
    }

    /**
     * Retire un agent individuel d'une tâche.
     */
    public function retirerAgentTache(int $tacheId, int $equipeId, int $agentId): array
    {
        $row = ProjetEquipeAgent::where('tache_id', $tacheId)
            ->where('equipe_id', $equipeId)
            ->where('agent_id', $agentId)
            ->firstOrFail();

        $projetId = $row->projet_id;
        $row->delete();

        return $this->getEquipesTache($tacheId, $projetId);
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    private function grouper($rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            $equipeId = $row->equipe_id;

            if (!isset($grouped[$equipeId])) {
                $grouped[$equipeId] = [
                    'equipe_id'  => $equipeId,
                    'equipe'     => $row->equipe ? [
                        'id'    => $row->equipe->id,
                        'nom'   => $row->equipe->nom,
                        'type'  => $row->equipe->type,
                        'actif' => $row->equipe->actif,
                    ] : null,
                    'agents' => [],
                ];
            }

            if ($row->agent_id) {
                $grouped[$equipeId]['agents'][] = [
                    'agent_id'      => $row->agent_id,
                    'role_projet'   => $row->role_projet,
                    'qualification' => $row->qualification,
                    'description'   => $row->description,
                    'statut'        => $row->statut ?? 'actif',
                    'agent'         => $row->agent ? [
                        'id'      => $row->agent->id,
                        'personne' => $row->agent->personne ? [
                            'prenom' => $row->agent->personne->prenom,
                            'nom'    => $row->agent->personne->nom,
                        ] : null,
                    ] : null,
                ];
            }
        }

        return array_values($grouped);
    }
}
