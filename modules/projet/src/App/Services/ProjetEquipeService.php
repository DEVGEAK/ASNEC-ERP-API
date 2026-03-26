<?php

namespace Asnec\Projet\App\Services;

use Asnec\Projet\App\Models\Projet;
use Asnec\Projet\App\Models\ProjetEquipeAgent;
use Illuminate\Support\Facades\DB;

class ProjetEquipeService
{
    /**
     * Retourne les équipes du projet, groupées par équipe avec leurs agents.
     */
    public function getEquipes(int $projetId): array
    {
        $rows = ProjetEquipeAgent::with(['equipe', 'agent.personne'])
            ->where('projet_id', $projetId)
            ->get();

        return $this->grouper($rows);
    }

    /**
     * Assigne une équipe à un projet avec ses agents optionnels.
     * Si agents est vide, insère une ligne (equipe_id, agent_id=null).
     */
    public function assignerEquipe(int $projetId, int $equipeId, array $agents = []): array
    {
        DB::beginTransaction();
        try {
            Projet::findOrFail($projetId);

            if (empty($agents)) {
                ProjetEquipeAgent::firstOrCreate([
                    'projet_id' => $projetId,
                    'equipe_id' => $equipeId,
                    'agent_id'  => null,
                ]);
            } else {
                // Supprimer la ligne "sans agent" si elle existe
                ProjetEquipeAgent::where('projet_id', $projetId)
                    ->where('equipe_id', $equipeId)
                    ->whereNull('agent_id')
                    ->delete();

                foreach ($agents as $agentData) {
                    ProjetEquipeAgent::updateOrCreate(
                        [
                            'projet_id' => $projetId,
                            'equipe_id' => $equipeId,
                            'agent_id'  => $agentData['agent_id'],
                        ],
                        ['role_projet' => $agentData['role_projet'] ?? null]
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
     * Retire une équipe entière (toutes ses lignes) d'un projet.
     */
    public function retirerEquipe(int $projetId, int $equipeId): array
    {
        ProjetEquipeAgent::where('projet_id', $projetId)
            ->where('equipe_id', $equipeId)
            ->delete();

        return $this->getEquipes($projetId);
    }

    /**
     * Synchronise toutes les équipes du projet.
     * Supprime les équipes non présentes, insère les nouvelles.
     */
    public function syncEquipes(int $projetId, array $equipes): array
    {
        DB::beginTransaction();
        try {
            Projet::findOrFail($projetId);

            // Supprimer toutes les lignes existantes
            ProjetEquipeAgent::where('projet_id', $projetId)->delete();

            foreach ($equipes as $equipeData) {
                $equipeId = $equipeData['equipe_id'];
                $agents   = $equipeData['agents'] ?? [];

                if (empty($agents)) {
                    ProjetEquipeAgent::create([
                        'projet_id'   => $projetId,
                        'equipe_id'   => $equipeId,
                        'agent_id'    => null,
                        'role_projet' => $equipeData['role_projet'] ?? null,
                    ]);
                } else {
                    foreach ($agents as $agentData) {
                        ProjetEquipeAgent::create([
                            'projet_id'   => $projetId,
                            'equipe_id'   => $equipeId,
                            'agent_id'    => $agentData['agent_id'],
                            'role_projet' => $agentData['role_projet'] ?? null,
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
     * Groupe les lignes par équipe.
     */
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
                    'agent_id'    => $row->agent_id,
                    'role_projet' => $row->role_projet,
                    'agent'       => $row->agent ? [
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
