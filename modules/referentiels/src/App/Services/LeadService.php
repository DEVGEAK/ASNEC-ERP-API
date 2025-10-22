<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\LeadInterface;
use Asnec\Referentiels\App\Models\Lead;
use Asnec\Referentiels\App\Models\LeadAgent;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class LeadService implements LeadInterface
{
    use AuthUserTrait;

    public function getAllLeads()
    {
        return Lead::with([
            'sourceLead',
            'secteurActivite',
            'agents',
            'leadsAgents.agent',
            'created_by',
            'updated_by',
            'delete_by'
        ])->get();
    }

    public function getLead(int $id)
    {
        return Lead::with([
            'sourceLead',
            'secteurActivite',
            'agents',
            'leadsAgents.agent',
            'created_by',
            'updated_by',
            'delete_by'
        ])->findOrFail($id);
    }

    public function createLead(array $data)
    {
        // Extraire agent_ids avant de créer le lead
        $agentIds = $data['agent_ids'] ?? [];
        unset($data['agent_ids']);

        $leadData = array_merge($data, [
            'code_lead_sys' => ASNEC::generateUniqueCode(
                model: new Lead(),
                column: 'code_lead_sys',
                prefix: 'LED',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
        ]);

        $lead = Lead::create($leadData);

        // Assigner les agents si fournis
        if (!empty($agentIds) && is_array($agentIds)) {
            $this->assignAgents($lead->id, $agentIds);
        }

        return $lead->load(['sourceLead', 'secteurActivite', 'agents', 'leadsAgents.agent']);
    }

    public function updateLead(array $data, int $id)
    {
        $lead = Lead::findOrFail($id);
        
        // Extraire agent_ids avant de mettre à jour le lead
        $agentIds = $data['agent_ids'] ?? null;
        unset($data['agent_ids']);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]);

        $lead->update($updateData);

        // Mettre à jour les agents si fournis
        if ($agentIds !== null && is_array($agentIds)) {
            // Supprimer les anciennes assignations
            LeadAgent::where('lead_id', $lead->id)->delete();
            // Créer les nouvelles
            if (!empty($agentIds)) {
                $this->assignAgents($lead->id, $agentIds);
            }
        }

        return $lead->fresh([
            'sourceLead',
            'secteurActivite',
            'agents',
            'leadsAgents.agent',
            'created_by',
            'updated_by',
            'delete_by'
        ]);
    }

    public function deleteLead(int $id)
    {
        $lead = Lead::findOrFail($id);
        $lead->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $lead->delete();

        return $lead;
    }

    public function assignAgents(int $leadId, array $agentIds)
    {
        $lead = Lead::findOrFail($leadId);
        $userId = $this->getAuthenticatedUserId();

        foreach ($agentIds as $agentId) {
            LeadAgent::updateOrCreate(
                [
                    'lead_id' => $leadId,
                    'agent_id' => $agentId
                ],
                [
                    'date_assignation' => now(),
                    'actif' => true,
                    'created_by' => $userId,
                ]
            );
        }

        return $lead->load('leadsAgents.agent');
    }

    public function removeAgent(int $leadId, int $agentId)
    {
        $leadAgent = LeadAgent::where('lead_id', $leadId)
                              ->where('agent_id', $agentId)
                              ->firstOrFail();
        
        $leadAgent->delete();

        return ['message' => 'Agent retiré avec succès'];
    }

    public function getLeadAgents(int $leadId)
    {
        return LeadAgent::where('lead_id', $leadId)
                       ->with('agent')
                       ->get();
    }
}

