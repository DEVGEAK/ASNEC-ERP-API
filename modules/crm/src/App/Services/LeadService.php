<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\LeadInterface;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\LeadAgent;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Models\Equipe;
use Asnec\Crm\App\Models\Ville;
use Asnec\Crm\Facades\CrmCode;
use App\Models\Agent;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class LeadService implements LeadInterface
{
    use AuthUserTrait;

    public function getAllLeads()
    {
        // Par défaut, masquer uniquement les leads PERDU
        // Ils ne s'afficheront que via filtres/recherche
        return Lead::with([
            'sourceLead',
            'secteurActivite',
            'agents',
            'leadsAgents.agent',
            'created_by',
            'updated_by',
            'delete_by'
        ])
        ->where('etat_lead', '!=', 'PERDU')
        ->orderByRaw("CASE 
            WHEN interet = 'ELEVE' THEN 1 
            WHEN interet = 'MOYEN' THEN 2 
            WHEN interet = 'FAIBLE' THEN 3 
            ELSE 4 
        END")
        ->orderBy('created_at', 'desc')
        ->get();
    }

    /**
     * Récupérer les leads avec pagination et filtres avancés
     *
     * @param array $filters
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getLeadsWithFilters(array $filters = [], int $perPage = 20)
    {
        // Optimiser les relations chargées pour améliorer les performances
        $query = Lead::with([
            'sourceLead:id,name',
            'secteurActivite:id,name',
            'agents' => function ($query) {
                $query->with('personne:id,nom,prenom');
            }
        ]);

        // Exclure les leads PERDU par défaut sauf si explicitement demandé dans les filtres
        // Si etat_lead est défini et contient PERDU, on l'inclut
        // Si etat_lead est défini mais ne contient pas PERDU, on l'exclut
        // Si etat_lead n'est pas défini et il n'y a pas de recherche, on exclut PERDU par défaut (vue kanban)
        $hasEtatLeadFilter = isset($filters['etat_lead']) && !empty($filters['etat_lead']);
        $hasSearch = !empty($filters['search']);
        
        if ($hasEtatLeadFilter) {
            // Si un filtre etat_lead est défini, utiliser ce filtre uniquement
            $etatLeads = is_array($filters['etat_lead']) ? $filters['etat_lead'] : [$filters['etat_lead']];
            // Le whereIn sera appliqué plus bas, pas besoin d'exclure ici
            // Si PERDU est dans la liste, il sera inclus, sinon il sera exclu naturellement
        } else {
            // Aucun filtre etat_lead : exclure PERDU par défaut sauf si recherche active
            if (!$hasSearch) {
                $query->where('etat_lead', '!=', 'PERDU');
            }
        }

        // Recherche globale
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('nom_complet', 'LIKE', "%{$search}%")
                  ->orWhere('entreprise', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('telephone', 'LIKE', "%{$search}%")
                  ->orWhere('code_lead_sys', 'LIKE', "%{$search}%");
            });
        }

        // Filtre par source (permet plusieurs sources)
        if (!empty($filters['source_leads_id'])) {
            if (is_array($filters['source_leads_id'])) {
                $query->whereIn('source_leads_id', $filters['source_leads_id']);
            } else {
                $query->where('source_leads_id', $filters['source_leads_id']);
            }
        }

        // Filtre par secteur d'activité (permet plusieurs secteurs)
        if (!empty($filters['secteur_activite_id'])) {
            if (is_array($filters['secteur_activite_id'])) {
                $query->whereIn('secteur_activite_id', $filters['secteur_activite_id']);
            } else {
                $query->where('secteur_activite_id', $filters['secteur_activite_id']);
            }
        }

        // Filtre par type (permet plusieurs types)
        if (!empty($filters['type'])) {
            if (is_array($filters['type'])) {
                $query->whereIn('type', $filters['type']);
            } else {
                $query->where('type', $filters['type']);
            }
        }

        // Filtre par taille (permet plusieurs tailles)
        if (!empty($filters['taille'])) {
            if (is_array($filters['taille'])) {
                $query->whereIn('taille', $filters['taille']);
            } else {
                $query->where('taille', $filters['taille']);
            }
        }

        // Filtre par intérêt (permet plusieurs intérêts)
        if (!empty($filters['interet'])) {
            if (is_array($filters['interet'])) {
                $query->whereIn('interet', $filters['interet']);
            } else {
                $query->where('interet', $filters['interet']);
            }
        }

        // Filtre par état (permet plusieurs états)
        if (!empty($filters['etat_lead'])) {
            if (is_array($filters['etat_lead'])) {
                $query->whereIn('etat_lead', $filters['etat_lead']);
            } else {
                $query->where('etat_lead', $filters['etat_lead']);
            }
        }

        // Filtre par score (min et max)
        if (isset($filters['score_min'])) {
            $query->where('score', '>=', $filters['score_min']);
        }
        if (isset($filters['score_max'])) {
            $query->where('score', '<=', $filters['score_max']);
        }

        // Filtre par budget estimatif (min et max)
        if (isset($filters['budget_estimatif_min'])) {
            $query->where('budget_estimatif', '>=', $filters['budget_estimatif_min']);
        }
        if (isset($filters['budget_estimatif_max'])) {
            $query->where('budget_estimatif', '<=', $filters['budget_estimatif_max']);
        }

        // Filtre par budget validé (min et max)
        if (isset($filters['budget_valide_min'])) {
            $query->where('budget_valide', '>=', $filters['budget_valide_min']);
        }
        if (isset($filters['budget_valide_max'])) {
            $query->where('budget_valide', '<=', $filters['budget_valide_max']);
        }

        // Filtre par date de dernière interaction
        if (!empty($filters['date_start'])) {
            $query->whereDate('date_derniere_interaction', '>=', $filters['date_start']);
        }
        if (!empty($filters['date_end'])) {
            $query->whereDate('date_derniere_interaction', '<=', $filters['date_end']);
        }

        // Filtre par date de création
        if (!empty($filters['date_creation_start'])) {
            $query->whereDate('created_at', '>=', $filters['date_creation_start']);
        }
        if (!empty($filters['date_creation_end'])) {
            $query->whereDate('created_at', '<=', $filters['date_creation_end']);
        }

        // Tri par défaut : intérêt (ELEVE > MOYEN > FAIBLE) puis date de création
        $sortBy = $filters['sort_by'] ?? 'interet';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        
        if ($sortBy === 'interet') {
            // Tri personnalisé pour l'intérêt : ELEVE > MOYEN > FAIBLE
            $query->orderByRaw("CASE 
                WHEN interet = 'ELEVE' THEN 1 
                WHEN interet = 'MOYEN' THEN 2 
                WHEN interet = 'FAIBLE' THEN 3 
                ELSE 4 
            END");
            $query->orderBy('created_at', 'desc');
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        return $query->paginate($perPage);
    }

    public function getLead(int $id)
    {
        // Charger uniquement les relations essentielles pour améliorer les performances
        $lead = Lead::with([
            'sourceLead:id,name',
            'secteurActivite:id,name',
            'equipe:id,nom,type',
            'agents' => function ($query) {
                $query->with('personne:id,nom,prenom');
            },
            'leadsAgents' => function ($query) {
                $query->with(['agent' => function ($q) {
                    $q->with('personne:id,nom,prenom');
                }]);
            }
        ])->findOrFail($id);

        // Charger les historiques de manière limitée (50 derniers) pour améliorer les performances
        $lead->load([
            'historiques' => function ($query) {
                $query->with(['user' => function ($q) {
                    $q->with(['agent.personne:id,nom,prenom']);
                }])
                      ->orderBy('created_at', 'desc')
                      ->limit(50);
            },
            'created_by' => function ($query) {
                $query->with(['agent.personne:id,nom,prenom']);
            },
            'updated_by' => function ($query) {
                $query->with(['agent.personne:id,nom,prenom']);
            }
        ]);

        // Transformer les historiques pour avoir le bon format avec created_by
        if ($lead->historiques) {
            $lead->historiques = $lead->historiques->map(function ($historique) {
                $user = $historique->user;
                $nom = '';
                $prenom = '';
                
                if ($user && $user->agent && $user->agent->personne) {
                    $nom = $user->agent->personne->nom ?? '';
                    $prenom = $user->agent->personne->prenom ?? '';
                }
                
                return [
                    'id' => $historique->id,
                    'action_type' => $historique->action_type,
                    'entity_type' => $historique->entity_type,
                    'entity_id' => $historique->entity_id,
                    'description' => $historique->description,
                    'content' => $historique->description, // Pour compatibilité
                    'metadata' => $historique->metadata,
                    'created_at' => $historique->created_at,
                    'created_by' => $user ? [
                        'id' => $user->id,
                        'username' => $user->username ?? '',
                        'nom' => $nom,
                        'prenom' => $prenom,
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
            'created_by' => $this->getAuthenticatedUserId(),
        ]);

        $hasCustomCode = !empty($leadData['code_lead_sys']);
        $maxAttempts = $hasCustomCode ? 1 : 5;
        $lastException = null;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $payload = $leadData;

            if (!$hasCustomCode) {
                $payload['code_lead_sys'] = CrmCode::lead();
            }

            try {
                $lead = Lead::create($payload);
                break;
            } catch (QueryException $e) {
                if (!$hasCustomCode && $this->isDuplicateLeadCodeException($e)) {
                    $lastException = $e;
                    continue;
                }

                throw $e;
            }
        }

        if (!isset($lead)) {
            throw $lastException ?? new \RuntimeException('Unable to generate a unique lead code.');
        }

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
            'secteur_activite_id', 'note_interne', 'raison_perte_id', 'equipe_id', 'ville_id'
        ]);
        
        // Sauvegarder l'ancienne équipe pour l'historique
        $oldEquipe = $lead->equipe;
        $oldEquipeName = $oldEquipe ? $oldEquipe->nom : null;
        
        // Si l'état devient PERDU et raison_perte_id est fourni, l'assigner
        // (la valeur est déjà dans $data, pas besoin de réassigner)
        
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

        // Gérer l'historique pour l'équipe
        if (isset($data['equipe_id'])) {
            $newEquipeId = $data['equipe_id'];
            $oldEquipeId = $oldValues['equipe_id'] ?? null;
            
            if ($oldEquipeId !== null && $newEquipeId === null) {
                // Équipe retirée
                HistoriqueLead::log(
                    $id,
                    'equipe_removed',
                    "Équipe retirée : {$oldEquipeName}",
                    [
                        'equipe_id' => $oldEquipeId,
                        'equipe_name' => $oldEquipeName
                    ]
                );
            } elseif ($oldEquipeId !== $newEquipeId && $newEquipeId !== null) {
                // Équipe changée
                $newEquipe = Equipe::find($newEquipeId);
                $newEquipeName = $newEquipe ? $newEquipe->nom : 'Équipe inconnue';
                
                $description = $oldEquipeId === null 
                    ? "Équipe assignée : {$newEquipeName}"
                    : "Équipe changée de {$oldEquipeName} à {$newEquipeName}";
                
                HistoriqueLead::log(
                    $id,
                    'equipe_changed',
                    $description,
                    [
                        'old_equipe_id' => $oldEquipeId,
                        'old_equipe_name' => $oldEquipeName,
                        'new_equipe_id' => $newEquipeId,
                        'new_equipe_name' => $newEquipeName
                    ]
                );
            }
        }

        // Créer l'historique avec les changements (sauf equipe_id qui est géré séparément)
        $changes = [];
        foreach ($data as $key => $newValue) {
            if ($key === 'equipe_id') {
                continue; // Déjà géré ci-dessus
            }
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

        $freshLead = $lead->fresh([
            'sourceLead',
            'secteurActivite',
            'equipe',
            'ville',
            'agents',
            'leadsAgents.agent',
            'created_by',
            'updated_by',
            'delete_by'
        ]);

        // Synchroniser les champs communs vers le Tiers lié (si existant)
        app(LeadTiersSyncService::class)->syncTiersFromLead($freshLead, $data);

        return $freshLead;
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

    private function isDuplicateLeadCodeException(QueryException $e): bool
    {
        $errorCode = $e->errorInfo[1] ?? null;
        $message = $e->getMessage();

        return $errorCode === 1062
            && is_string($message)
            && str_contains($message, 'leads_code_lead_sys_unique');
    }
}


