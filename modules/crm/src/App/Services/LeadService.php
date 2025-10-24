<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\LeadInterface;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\LeadAgent;
use Asnec\Crm\App\Models\HistoriqueLead;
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
        $lead = Lead::with([
            'sourceLead',
            'secteurActivite',
            'agents.personne',
            'leadsAgents.agent.personne',
            'historiques.user',
            'created_by',
            'updated_by',
            'delete_by'
        ])->findOrFail($id);

        // Transformer les historiques pour avoir le bon format avec created_by
        if ($lead->historiques) {
            $lead->historiques = $lead->historiques->map(function ($historique) {
                return [
                    'id' => $historique->id,
                    'action_type' => $historique->action_type,
                    'entity_type' => $historique->entity_type,
                    'entity_id' => $historique->entity_id,
                    'description' => $historique->description,
                    'content' => $historique->description, // Pour compatibilité
                    'metadata' => $historique->metadata,
                    'created_at' => $historique->created_at,
                    'created_by' => $historique->user ? [
                        'id' => $historique->user->id,
                        'username' => $historique->user->username,
                        'nom' => $historique->user->nom ?? '',
                        'prenom' => $historique->user->prenom ?? '',
                    ] : null,
                ];
            });
        }

        return $lead;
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

        // Créer l'historique de création avec la nouvelle structure
        HistoriqueLead::log(
            $lead->id,
            'lead_created',
            'Lead créé',
            []
        );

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

    public function syncAgents(int $leadId, array $agentIds)
    {
        $lead = Lead::findOrFail($leadId);
        $userId = $this->getAuthenticatedUserId();

        // Récupérer les anciens agents
        $oldAgentIds = LeadAgent::where('lead_id', $leadId)->pluck('agent_id')->toArray();

        // Supprimer toutes les anciennes assignations
        LeadAgent::where('lead_id', $leadId)->delete();

        // Créer les nouvelles assignations
        foreach ($agentIds as $agentId) {
            LeadAgent::create([
                'lead_id' => $leadId,
                'agent_id' => $agentId,
                'date_assignation' => now(),
                'actif' => true,
                'created_by' => $userId,
            ]);
        }

        // Créer l'historique de synchronisation
        $added = array_diff($agentIds, $oldAgentIds);
        $removed = array_diff($oldAgentIds, $agentIds);

        if (count($added) > 0 || count($removed) > 0) {
            $description = 'Agents synchronisés';
            if (count($added) > 0) {
                $description .= ' - ' . count($added) . ' agent(s) ajouté(s)';
            }
            if (count($removed) > 0) {
                $description .= ' - ' . count($removed) . ' agent(s) retiré(s)';
            }

            HistoriqueLead::log(
                $leadId,
                'agents_synced',
                $description,
                [
                    'added' => count($added),
                    'removed' => count($removed)
                ]
            );
        }

        return $lead->load(['leadsAgents.agent', 'agents.personne']);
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


