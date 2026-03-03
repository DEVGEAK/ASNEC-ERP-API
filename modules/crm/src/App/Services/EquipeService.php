<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\EquipeInterface;
use Asnec\Crm\App\Models\Equipe;
use Illuminate\Support\Facades\DB;

class EquipeService implements EquipeInterface
{
    use AuthUserTrait;

    public function getAllEquipes()
    {
        return Equipe::with([
            'agents.personne',
            'createdBy',
            'updatedBy'
        ])
        ->orderBy('created_at', 'desc')
        ->get();
    }

    public function getEquipe(int $id)
    {
        return Equipe::with([
            'agents.personne',
            'leads',
            'opportunites',
            'createdBy',
            'updatedBy'
        ])->findOrFail($id);
    }

    public function createEquipe(array $data)
    {
        DB::beginTransaction();
        try {
            $userId = $this->getAuthenticatedUserId();

            $equipe = Equipe::create([
                'nom' => $data['nom'],
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'actif' => $data['actif'] ?? true,
                'created_by' => $userId,
            ]);

            // Attacher les agents si fournis
            if (!empty($data['agent_ids'])) {
                $this->assignAgents($equipe->id, $data['agent_ids']);
            }

            DB::commit();
            return $equipe->load(['agents.personne']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateEquipe(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $userId = $this->getAuthenticatedUserId();
            $equipe = Equipe::findOrFail($id);

            $equipe->update([
                'nom' => $data['nom'] ?? $equipe->nom,
                'type' => $data['type'] ?? $equipe->type,
                'description' => $data['description'] ?? $equipe->description,
                'actif' => $data['actif'] ?? $equipe->actif,
                'updated_by' => $userId,
            ]);

            // Mettre à jour les agents si fournis
            if (isset($data['agent_ids'])) {
                $equipe->agents()->sync([]);
                $this->assignAgents($equipe->id, $data['agent_ids']);
            }

            DB::commit();
            return $equipe->load(['agents.personne']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteEquipe(int $id)
    {
        $userId = $this->getAuthenticatedUserId();
        $equipe = Equipe::findOrFail($id);

        $equipe->update(['deleted_by' => $userId]);
        $equipe->delete();

        return $equipe;
    }

    public function assignAgents(int $equipeId, array $agentIds)
    {
        $equipe = Equipe::findOrFail($equipeId);

        foreach ($agentIds as $agentData) {
            if (is_array($agentData)) {
                $equipe->agents()->attach($agentData['agent_id'], [
                    'role_equipe' => $agentData['role_equipe'] ?? null
                ]);
            } else {
                $equipe->agents()->attach($agentData);
            }
        }

        return $equipe->load(['agents.personne']);
    }

    public function removeAgent(int $equipeId, int $agentId)
    {
        $equipe = Equipe::findOrFail($equipeId);
        $equipe->agents()->detach($agentId);

        return $equipe->load(['agents.personne']);
    }

    public function getEquipeAgents(int $equipeId)
    {
        $equipe = Equipe::with(['agents.personne'])->findOrFail($equipeId);
        return $equipe->agents;
    }

    public function toggleStatus(int $id)
    {
        $equipe = Equipe::findOrFail($id);
        $equipe->actif = !$equipe->actif;
        $equipe->save();

        return $equipe;
    }
}
