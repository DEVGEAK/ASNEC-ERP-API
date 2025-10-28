<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\OpportuniteInterface;
use Asnec\Referentiels\App\Models\Opportunite;
use Asnec\Referentiels\App\Models\OpportuniteAgent;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Facades\DB;

class OpportuniteService implements OpportuniteInterface
{
    use AuthUserTrait;

    public function getAllOpportunites()
    {
        return Opportunite::with([
            'lead',
            'client',
            'agents.personne',
            'created_by',
            'updated_by'
        ])->orderBy('created_at', 'desc')->get();
    }

    public function getOpportunite(int $id)
    {
        return Opportunite::with([
            'lead',
            'client',
            'agents.personne',
            'created_by',
            'updated_by'
        ])->findOrFail($id);
    }

    public function createOpportunite(array $data)
    {
        DB::beginTransaction();
        try {
            // Extraire agent_ids avant de créer l'opportunité
            $agentIds = $data['agent_ids'] ?? [];
            unset($data['agent_ids']);

            $opportuniteData = array_merge($data, [
                'code_opportunite_sys' => ASNEC::generateUniqueCode(
                    model: new Opportunite(),
                    column: 'code_opportunite_sys',
                    prefix: 'OPP',
                    length: 10
                ),
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            $opportunite = Opportunite::create($opportuniteData);

            // Assigner les agents
            if (!empty($agentIds)) {
                foreach ($agentIds as $agentId) {
                    OpportuniteAgent::create([
                        'opportunite_id' => $opportunite->id,
                        'agent_id' => $agentId,
                        'date_assignation' => now(),
                        'actif' => true,
                    ]);
                }
            }

            DB::commit();
            return $opportunite->load(['lead', 'client', 'agents.personne']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateOpportunite(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $opportunite = Opportunite::findOrFail($id);

            // Extraire agent_ids
            $agentIds = $data['agent_ids'] ?? [];
            unset($data['agent_ids']);

            $updateData = array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            $opportunite->update($updateData);

            // Mettre à jour les agents
            if (isset($agentIds)) {
                // Supprimer les anciennes assignations
                OpportuniteAgent::where('opportunite_id', $opportunite->id)->delete();

                // Créer les nouvelles assignations
                foreach ($agentIds as $agentId) {
                    OpportuniteAgent::create([
                        'opportunite_id' => $opportunite->id,
                        'agent_id' => $agentId,
                        'date_assignation' => now(),
                        'actif' => true,
                    ]);
                }
            }

            DB::commit();
            return $opportunite->fresh(['lead', 'client', 'agents.personne', 'created_by', 'updated_by']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteOpportunite(int $id)
    {
        $opportunite = Opportunite::findOrFail($id);
        $opportunite->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $opportunite->delete();

        return $opportunite;
    }
}

