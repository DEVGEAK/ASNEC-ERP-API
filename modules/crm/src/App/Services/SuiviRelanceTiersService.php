<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\SuiviRelanceTiersInterface;
use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Crm\App\Models\Lead;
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
            
            // Incrémenter les compteurs du lead si la relance est associée à un lead
            if (isset($data['lead_id']) && $data['lead_id']) {
                $lead = Lead::find($data['lead_id']);
                if ($lead) {
                    if ($relance->statut === 'PLANIFIE') {
                        $lead->increment('nombre_relance_planifie');
                    } elseif ($relance->statut === 'REALISE') {
                        $lead->increment('nombre_relance_realise');
                    }
                }
            }
            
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
            $oldStatut = $relance->statut;
            $oldLeadId = $relance->lead_id;
            $newLeadId = $data['lead_id'] ?? $relance->lead_id;
            
            $updateData = array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            $relance->update($updateData);
            
            // Gérer les changements de statut pour les leads
            $leadId = $newLeadId ?? $oldLeadId;
            if ($leadId) {
                $lead = Lead::find($leadId);
                if ($lead) {
                    // Si le statut a changé
                    if (isset($data['statut']) && $data['statut'] !== $oldStatut) {
                        // Décrémenter l'ancien statut
                        if ($oldStatut === 'PLANIFIE') {
                            $lead->decrement('nombre_relance_planifie');
                        } elseif ($oldStatut === 'REALISE') {
                            $lead->decrement('nombre_relance_realise');
                        }
                        
                        // Incrémenter le nouveau statut
                        if ($data['statut'] === 'PLANIFIE') {
                            $lead->increment('nombre_relance_planifie');
                        } elseif ($data['statut'] === 'REALISE') {
                            $lead->increment('nombre_relance_realise');
                        }
                    }
                }
            }
            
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


