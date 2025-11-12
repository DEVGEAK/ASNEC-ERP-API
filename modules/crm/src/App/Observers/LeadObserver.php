<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueLead;
use Illuminate\Support\Facades\Log;

class LeadObserver
{
    /**
     * Handle the Lead "updating" event.
     * Met à jour automatiquement date_derniere_interaction lors de toute modification
     */
    public function updating(Lead $lead): void
    {
        // Mettre à jour date_derniere_interaction si le lead est modifié
        if ($lead->isDirty() && !$lead->isDirty('date_derniere_interaction')) {
            $lead->date_derniere_interaction = now();
        }
    }

    /**
     * Handle the Lead "updated" event.
     * Enregistre les changements importants dans l'historique
     */
    public function updated(Lead $lead): void
    {
        // Logger le changement d'état
        if ($lead->wasChanged('etat_lead')) {
            $description = "Changement d'état : " . $lead->getOriginal('etat_lead') . " → " . $lead->etat_lead;

            HistoriqueLead::log(
                $lead->id,
                'changement_etat',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'ancien_etat' => $lead->getOriginal('etat_lead'),
                    'nouveau_etat' => $lead->etat_lead,
                    'raison_perte_id' => $lead->raison_perte_id,
                ]
            );
        }

        // Logger le changement d'intérêt
        if ($lead->wasChanged('interet')) {
            $description = "Changement d'intérêt : " . $lead->getOriginal('interet') . " → " . $lead->interet;

            HistoriqueLead::log(
                $lead->id,
                'changement_interet',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'ancien_interet' => $lead->getOriginal('interet'),
                    'nouveau_interet' => $lead->interet,
                ]
            );
        }

        // Logger le changement de budget estimatif
        if ($lead->wasChanged('budget_estimatif')) {
            $ancienBudget = number_format($lead->getOriginal('budget_estimatif'), 2, ',', ' ') . ' €';
            $nouveauBudget = number_format($lead->budget_estimatif, 2, ',', ' ') . ' €';
            $description = "Modification du budget estimatif : " . $ancienBudget . " → " . $nouveauBudget;

            HistoriqueLead::log(
                $lead->id,
                'modification_budget',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'ancien_budget' => $lead->getOriginal('budget_estimatif'),
                    'nouveau_budget' => $lead->budget_estimatif,
                ]
            );
        }

        // Logger le changement de score
        if ($lead->wasChanged('score')) {
            $description = "Modification du score : " . $lead->getOriginal('score') . " → " . $lead->score;

            HistoriqueLead::log(
                $lead->id,
                'modification_score',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'ancien_score' => $lead->getOriginal('score'),
                    'nouveau_score' => $lead->score,
                ]
            );
        }

        // Logger le changement d'agent assigné
        if ($lead->wasChanged('agent_id')) {
            $description = "Changement d'agent assigné";
            if ($lead->agent_id && $lead->agent) {
                $description .= " : Assigné à " . $lead->agent->name;
            } elseif (!$lead->agent_id) {
                $description .= " : Agent désassigné";
            }

            HistoriqueLead::log(
                $lead->id,
                'changement_agent',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'ancien_agent_id' => $lead->getOriginal('agent_id'),
                    'nouveau_agent_id' => $lead->agent_id,
                ]
            );
        }

        // Logger le changement de source
        if ($lead->wasChanged('source_lead_id')) {
            $description = "Changement de source du lead";
            if ($lead->sourceLead) {
                $description .= " : " . $lead->sourceLead->libelle;
            }

            HistoriqueLead::log(
                $lead->id,
                'changement_source',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'ancienne_source_id' => $lead->getOriginal('source_lead_id'),
                    'nouvelle_source_id' => $lead->source_lead_id,
                ]
            );
        }

        // Logger les autres modifications importantes
        $autresModifications = [];
        if ($lead->wasChanged('entreprise')) {
            $autresModifications[] = "Entreprise : " . $lead->entreprise;
        }
        if ($lead->wasChanged('email')) {
            $autresModifications[] = "Email : " . $lead->email;
        }
        if ($lead->wasChanged('telephone')) {
            $autresModifications[] = "Téléphone : " . $lead->telephone;
        }
        if ($lead->wasChanged('secteur_activite_id')) {
            $autresModifications[] = "Secteur d'activité modifié";
        }

        if (!empty($autresModifications)) {
            $description = "Modification des informations du lead - " . implode(", ", $autresModifications);

            HistoriqueLead::log(
                $lead->id,
                'modification_lead',
                $description,
                [
                    'entity_type' => 'lead',
                    'entity_id' => $lead->id,
                    'changes' => $lead->getChanges(),
                ]
            );
        }
    }
}
