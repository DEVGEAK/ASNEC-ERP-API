<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\SuiviRelanceTiersInterface;
use Asnec\Referentiels\App\Models\SuiviRelanceTiers;
use Illuminate\Support\Facades\DB;

class SuiviRelanceTiersService implements SuiviRelanceTiersInterface
{
    use AuthUserTrait;

    public function getAllSuiviRelances()
    {
        return SuiviRelanceTiers::with([
            'tiers',
            'lead',
            'opportunite',
            'objetRelance',
            'created_by',
            'updated_by'
        ])->orderBy('date_prevue', 'desc')->get();
    }

    public function getSuiviRelance(int $id)
    {
        return SuiviRelanceTiers::with([
            'tiers',
            'lead',
            'opportunite',
            'objetRelance',
            'created_by',
            'updated_by'
        ])->findOrFail($id);
    }

    public function createSuiviRelance(array $data)
    {
        DB::beginTransaction();
        try {
            $relanceData = array_merge($data, [
                'created_by' => $this->getAuthenticatedUserId(),
            ]);

            $relance = SuiviRelanceTiers::create($relanceData);
            DB::commit();

            return $relance->load([
                'tiers',
                'lead',
                'opportunite',
                'objetRelance',
                'created_by'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function updateSuiviRelance(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            $relance = SuiviRelanceTiers::findOrFail($id);
            
            $updateData = array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            $relance->update($updateData);
            DB::commit();

            return $relance->fresh([
                'tiers',
                'lead',
                'opportunite',
                'objetRelance',
                'created_by',
                'updated_by'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function deleteSuiviRelance(int $id)
    {
        DB::beginTransaction();
        try {
            $relance = SuiviRelanceTiers::findOrFail($id);
            $relance->delete();
            DB::commit();
            return $relance;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getRelancesByTiers(int $tiersId)
    {
        return SuiviRelanceTiers::byTiers($tiersId)
            ->with(['objetRelance', 'created_by'])
            ->orderBy('date_prevue', 'desc')
            ->get();
    }

    public function getRelancesByLead(int $leadId)
    {
        return SuiviRelanceTiers::byLead($leadId)
            ->with(['objetRelance', 'created_by'])
            ->orderBy('date_prevue', 'desc')
            ->get();
    }

    public function getRelancesByOpportunite(int $opportuniteId)
    {
        return SuiviRelanceTiers::byOpportunite($opportuniteId)
            ->with(['objetRelance', 'created_by'])
            ->orderBy('date_prevue', 'desc')
            ->get();
    }
}

