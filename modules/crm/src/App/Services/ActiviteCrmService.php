<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\ActiviteCrmInterface;
use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\Lead;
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
            
            // Incrémenter les compteurs du lead si l'activité est associée à un lead
            if (isset($data['lead_id']) && $data['lead_id']) {
                $lead = Lead::find($data['lead_id']);
                if ($lead) {
                    if ($activite->statut === 'PLANIFIE') {
                        $lead->increment('nombre_activite_planifie');
                    } elseif ($activite->statut === 'TERMINE') {
                        $lead->increment('nombre_activite_realise');
                    }
                }
            }
            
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
            $oldStatut = $activite->statut;
            $oldLeadId = $activite->lead_id;
            $newLeadId = $data['lead_id'] ?? $activite->lead_id;

            $updateData = array_merge($data, [
                'updated_by' => $this->getAuthenticatedUserId(),
            ]);

            $activite->update($updateData);
            
            // Gérer les changements de statut pour les leads
            $leadId = $newLeadId ?? $oldLeadId;
            if ($leadId) {
                $lead = Lead::find($leadId);
                if ($lead) {
                    // Si le statut a changé
                    if (isset($data['statut']) && $data['statut'] !== $oldStatut) {
                        // Décrémenter l'ancien statut
                        if ($oldStatut === 'PLANIFIE') {
                            $lead->decrement('nombre_activite_planifie');
                        } elseif ($oldStatut === 'TERMINE') {
                            $lead->decrement('nombre_activite_realise');
                        }
                        
                        // Incrémenter le nouveau statut
                        if ($data['statut'] === 'PLANIFIE') {
                            $lead->increment('nombre_activite_planifie');
                        } elseif ($data['statut'] === 'TERMINE') {
                            $lead->increment('nombre_activite_realise');
                        }
                    }
                }
            }
            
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

