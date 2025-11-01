<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\LeadInterface;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\LeadAgent;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Facades\ASNEC;
use App\Models\Agent;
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
        ])
        ->orderBy('created_at', 'desc')
        ->get();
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

        // S'assurer que les relations sont bien chargées et accessibles
        // Recharger explicitement les relations pour garantir leur présence
        $lead->loadMissing(['sourceLead', 'secteurActivite']);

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
        
        // Sauvegarder les valeurs avant modification pour l'historique
        $oldValues = $lead->only([
            'nom_complet', 'entreprise', 'email', 'telephone', 'fonction',
            'etat_lead', 'interet', 'taille', 'score', 'source_leads_id',
            'secteur_activite_id', 'note_interne'
        ]);
        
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

        // Créer l'historique avec les changements
        $changes = [];
        foreach ($data as $key => $newValue) {
            if (isset($oldValues[$key]) && $oldValues[$key] != $newValue) {
                $changes[$key] = [
                    'old' => $oldValues[$key],
                    'new' => $newValue
                ];
            }
        }

        if (!empty($changes)) {
            $description = "Lead modifié";
            if (isset($changes['etat_lead'])) {
                $description = "État changé de {$changes['etat_lead']['old']} à {$changes['etat_lead']['new']}";
            } elseif (isset($changes['nom_complet']) || isset($changes['entreprise'])) {
                $description = "Informations du lead mises à jour";
            }

            HistoriqueLead::log(
                $id,
                'updated',
                $description,
                ['changes' => $changes]
            );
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
        
        // Créer l'historique avant suppression
        HistoriqueLead::log(
            $id,
            'deleted',
            "Lead supprimé : {$lead->nom_complet} ({$lead->entreprise})",
            [
                'email' => $lead->email,
                'etat' => $lead->etat_lead
            ]
        );
        
        $lead->delete();

        return $lead;
    }

    public function assignAgents(int $leadId, array $agentIds)
    {
        $lead = Lead::findOrFail($leadId);
        $userId = $this->getAuthenticatedUserId();

        $newAssignments = [];
        foreach ($agentIds as $agentId) {
            $result = LeadAgent::updateOrCreate(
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
            
            if ($result->wasRecentlyCreated) {
                $newAssignments[] = $agentId;
            }
        }

        // Créer l'historique si de nouveaux agents ont été assignés
        if (!empty($newAssignments)) {
            $agents = Agent::with('personne')
                ->whereIn('id', $newAssignments)
                ->get()
                ->map(function($agent) {
                    $prenom = $agent->personne->prenom ?? '';
                    $nom = $agent->personne->nom ?? '';
                    return trim("$prenom $nom") ?: "Agent #{$agent->id}";
                })
                ->toArray();
            
            $description = count($newAssignments) === 1 
                ? "Agent assigné : " . implode(', ', $agents)
                : count($newAssignments) . " agents assignés : " . implode(', ', $agents);

            HistoriqueLead::log(
                $leadId,
                'agents_assigned',
                $description,
                ['agent_ids' => $newAssignments]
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

        // Créer l'historique de synchronisation avec les noms des agents
        $added = array_diff($agentIds, $oldAgentIds);
        $removed = array_diff($oldAgentIds, $agentIds);

        if (count($added) > 0 || count($removed) > 0) {
            $description = 'Agents synchronisés';
            
            // Récupérer les noms des agents ajoutés
            if (count($added) > 0) {
                $addedAgents = Agent::with('personne')
                    ->whereIn('id', $added)
                    ->get()
                    ->map(function($agent) {
                        $prenom = $agent->personne->prenom ?? '';
                        $nom = $agent->personne->nom ?? '';
                        return trim("$prenom $nom") ?: "Agent #{$agent->id}";
                    })
                    ->toArray();
                
                $description .= ' - Ajoutés : ' . implode(', ', $addedAgents);
            }
            
            // Récupérer les noms des agents retirés
            if (count($removed) > 0) {
                $removedAgents = Agent::with('personne')
                    ->whereIn('id', $removed)
                    ->get()
                    ->map(function($agent) {
                        $prenom = $agent->personne->prenom ?? '';
                        $nom = $agent->personne->nom ?? '';
                        return trim("$prenom $nom") ?: "Agent #{$agent->id}";
                    })
                    ->toArray();
                
                $description .= ' - Retirés : ' . implode(', ', $removedAgents);
            }

            HistoriqueLead::log(
                $leadId,
                'agents_synced',
                $description,
                [
                    'added' => $added,
                    'removed' => $removed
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

        // Récupérer le nom de l'agent avant de le retirer
        $agent = Agent::with('personne')->find($agentId);
        $agentName = 'Agent inconnu';
        if ($agent && $agent->personne) {
            $prenom = $agent->personne->prenom ?? '';
            $nom = $agent->personne->nom ?? '';
            $agentName = trim("$prenom $nom") ?: "Agent #{$agentId}";
        }

        $leadAgent->delete();

        // Créer l'historique avec le nom de l'agent
        HistoriqueLead::log(
            $leadId,
            'agent_removed',
            "Agent retiré : {$agentName}",
            [
                'agent_id' => $agentId,
                'agent_name' => $agentName
            ]
        );

        return ['message' => 'Agent retiré avec succès'];
    }

    public function getLeadAgents(int $leadId)
    {
        return LeadAgent::where('lead_id', $leadId)
                       ->with('agent')
                       ->get();
    }
}


