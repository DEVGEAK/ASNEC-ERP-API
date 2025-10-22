<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\ActiviteCrmInterface;
use Asnec\Referentiels\App\Models\ActiviteCrm;
use Illuminate\Support\Facades\DB;

class ActiviteCrmService implements ActiviteCrmInterface
{
    use AuthUserTrait;

    public function getAllActivites()
    {
        return ActiviteCrm::with([
            'tiers',
            'lead',
            'opportunite',
            'typeActivite',
            'createdBy',
            'updatedBy'
        ])->orderBy('date_debut', 'desc')->get();
    }

    public function getActivite(int $id)
    {
        return ActiviteCrm::with([
            'tiers',
            'lead',
            'opportunite',
            'typeActivite',
            'createdBy',
            'updatedBy'
        ])->findOrFail($id);
    }

    public function createActivite(array $data)
    {
        DB::beginTransaction();
        try {
            $activiteData = array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            $activite = ActiviteCrm::create($activiteData);
            DB::commit();

            return $activite->load([
                'tiers',
                'lead',
                'opportunite',
                'typeActivite',
                'createdBy'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateActivite(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $activite = ActiviteCrm::findOrFail($id);

            $updateData = array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            $activite->update($updateData);
            DB::commit();

            return $activite->fresh([
                'tiers',
                'lead',
                'opportunite',
                'typeActivite',
                'createdBy',
                'updatedBy'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteActivite(int $id)
    {
        DB::beginTransaction();
        try {
            $activite = ActiviteCrm::findOrFail($id);
            $activite->delete();
            DB::commit();
            return $activite;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getActivitesByTiers(int $tiersId)
    {
        return ActiviteCrm::byTiers($tiersId)
            ->with(['typeActivite', 'createdBy'])
            ->orderBy('date_debut', 'desc')
            ->get();
    }

    public function getActivitesByLead(int $leadId)
    {
        return ActiviteCrm::byLead($leadId)
            ->with(['typeActivite', 'createdBy'])
            ->orderBy('date_debut', 'desc')
            ->get();
    }

    public function getActivitesByOpportunite(int $opportuniteId)
    {
        return ActiviteCrm::byOpportunite($opportuniteId)
            ->with(['typeActivite', 'createdBy'])
            ->orderBy('date_debut', 'desc')
            ->get();
    }
}
