<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\Lead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Exception;

class OpportuniteObserver
{
    /**
     * Handle the Opportunite "creating" event.
     *
     * VALIDATION & SYNCHRONISATION À LA CRÉATION
     */
    public function creating(Opportunite $opportunite): void
    {
        // 1. VALIDATION EXCLUSIVE : lead_id OU tiers_id
        $this->validateLeadOrTiers($opportunite);

        // 2. SYNCHRONISATION AUTOMATIQUE DEPUIS LEAD
        $this->syncFromLead($opportunite);

        // 3. VALIDATION MÉTIER
        $this->validateBusinessRules($opportunite);
    }

    /**
     * Handle the Opportunite "created" event.
     *
     * ENREGISTREMENT DE LA CRÉATION DANS L'HISTORIQUE
     */
    public function created(Opportunite $opportunite): void
    {
        // Enregistrer dans l'historique de l'opportunité
        $description = "Opportunité créée : " . ($opportunite->nom_opportunite ?? 'Sans titre') . " - Budget : " . number_format($opportunite->montant_previsionnel ?? 0, 2, ',', ' ') . ' €';
        
        HistoriqueOpportunite::log(
            $opportunite->id,
            'opportunite_created',
            $description,
            null,
            null,
            [
                'entity_type' => 'opportunite',
                'entity_id' => $opportunite->id,
                'nom_opportunite' => $opportunite->nom_opportunite,
                'montant_previsionnel' => $opportunite->montant_previsionnel,
                'etape_pipeline' => $opportunite->etape_pipeline,
                'priorite' => $opportunite->priorite,
            ]
        );

        // Enregistrer aussi dans l'historique du lead si lié
        if ($opportunite->lead_id) {
            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $opportunite->lead_id,
                'opportunite_created',
                "Opportunité créée : " . ($opportunite->nom_opportunite ?? 'Sans titre'),
                [
                    'entity_type' => 'opportunite',
                    'entity_id' => $opportunite->id,
                    'nom_opportunite' => $opportunite->nom_opportunite,
                    'montant_previsionnel' => $opportunite->montant_previsionnel,
                ]
            );
        }
    }

    /**
     * Handle the Opportunite "updating" event.
     *
     * VALIDATION & SYNCHRONISATION À LA MISE À JOUR
     */
    public function updating(Opportunite $opportunite): void
    {
        // 1. BLOQUER MODIFICATION SI OPPORTUNITÉ PERDUE
        if ($opportunite->getOriginal('etape_pipeline') === 'PERDU'
            && $opportunite->isDirty()
            && !$opportunite->isDirty('etape_pipeline')) {
            throw new Exception("Impossible de modifier une opportunité perdue. Réactivez-la d'abord.");
        }

        // 2. VALIDATION EXCLUSIVE : lead_id OU tiers_id
        if ($opportunite->isDirty(['lead_id', 'tiers_id'])) {
            $this->validateLeadOrTiers($opportunite);
        }

        // 3. VALIDATION MÉTIER
        $this->validateBusinessRules($opportunite);

        // 4. SYNCHRONISATION BIDIRECTIONNELLE LEAD
        if ($opportunite->isDirty('etape_pipeline')) {
            $this->syncToLead($opportunite);
        }
    }

    /**
     * Handle the Opportunite "updated" event.
     *
     * ENREGISTREMENT DANS L'HISTORIQUE
     */
    public function updated(Opportunite $opportunite): void
    {
        // Logger les changements importants
        if ($opportunite->wasChanged('etape_pipeline')) {
            $description = "Changement d'étape : " . $opportunite->getOriginal('etape_pipeline') . " → " . $opportunite->etape_pipeline;

            if ($opportunite->etape_pipeline === 'GAGNE') {
                $description .= " - Opportunité GAGNÉE ! 🎉";
            } elseif ($opportunite->etape_pipeline === 'PERDU') {
                $description .= " - Opportunité perdue";
            }

            HistoriqueOpportunite::log(
                $opportunite->id,
                'changement_etape',
                'etape_pipeline',
                $opportunite->getOriginal('etape_pipeline'),
                $opportunite->etape_pipeline,
                [
                    'description' => $description,
                    'probabilite' => $opportunite->probabilite,
                    'raison_perte_id' => $opportunite->raison_perte_id,
                ]
            );

            // Logger aussi dans l'historique du lead si lié
            if ($opportunite->lead_id) {
                \Asnec\Crm\App\Models\HistoriqueLead::log(
                    $opportunite->lead_id,
                    'opportunite_etape_changed',
                    "Opportunité #{$opportunite->id} : " . $description,
                    [
                        'entity_type' => 'opportunite',
                        'entity_id' => $opportunite->id,
                        'etape' => $opportunite->etape_pipeline,
                    ]
                );
            }
        }

        if ($opportunite->wasChanged('montant_previsionnel')) {
            $ancienBudget = number_format($opportunite->getOriginal('montant_previsionnel') ?? 0, 2, ',', ' ') . ' €';
            $nouveauBudget = number_format($opportunite->montant_previsionnel ?? 0, 2, ',', ' ') . ' €';

            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_budget',
                'montant_previsionnel',
                $opportunite->getOriginal('montant_previsionnel'),
                $opportunite->montant_previsionnel,
                [
                    'description' => "Modification du budget estimatif : " . $ancienBudget . " → " . $nouveauBudget,
                ]
            );
        }

        if ($opportunite->wasChanged('priorite')) {
            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_priorite',
                'priorite',
                $opportunite->getOriginal('priorite'),
                $opportunite->priorite,
                [
                    'description' => "Changement de priorité : " . $opportunite->getOriginal('priorite') . " → " . $opportunite->priorite,
                ]
            );
        }

        if ($opportunite->wasChanged('probabilite')) {
            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification_probabilite',
                'probabilite',
                $opportunite->getOriginal('probabilite'),
                $opportunite->probabilite,
                [
                    'description' => "Modification de la probabilité : " . $opportunite->getOriginal('probabilite') . "% → " . $opportunite->probabilite . "%",
                ]
            );
        }
    }

    // MÉTHODES PRIVÉES

    /**
     * VALIDATION EXCLUSIVE : lead_id OU tiers_id
     */
    private function validateLeadOrTiers(Opportunite $opportunite): void
    {
        // Règle 1 : Au moins l'un des deux
        if (!$opportunite->lead_id && !$opportunite->tiers_id) {
            throw new Exception(
                "Une opportunité doit être liée soit à un Lead, soit à un Tiers (Client)."
            );
        }

        // Règle 2 : Cohérence si les deux sont renseignés
        if ($opportunite->lead_id && $opportunite->tiers_id) {
            $lead = Lead::find($opportunite->lead_id);

            if (!$lead) {
                throw new Exception("Le lead #{$opportunite->lead_id} n'existe pas.");
            }

            // Si le lead a un tiers_id, il DOIT correspondre
            if ($lead->tiers_id && $lead->tiers_id !== $opportunite->tiers_id) {
                throw new Exception(
                    "Incohérence : Le lead #{$lead->id} est lié au tiers #{$lead->tiers_id}, " .
                    "mais l'opportunité est liée au tiers #{$opportunite->tiers_id}. " .
                    "Les deux doivent correspondre."
                );
            }
        }
    }

    /**
     * SYNCHRONISATION AUTOMATIQUE DEPUIS LEAD
     */
    private function syncFromLead(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = Lead::with(['sourceLead', 'secteurActivite'])->find($opportunite->lead_id);

        if (!$lead) {
            return;
        }

        // Copier automatiquement tiers_id si non renseigné
        if (!$opportunite->tiers_id && $lead->tiers_id) {
            $opportunite->tiers_id = $lead->tiers_id;
        }

        // Copier source commerciale
        if (!$opportunite->source_leads_id && $lead->source_leads_id) {
            $opportunite->source_leads_id = $lead->source_leads_id;
        }

        // Copier secteur d'activité
        if (!$opportunite->secteur_activite_id && $lead->secteur_activite_id) {
            $opportunite->secteur_activite_id = $lead->secteur_activite_id;
        }

        // Copier taille entreprise
        if (!$opportunite->taille && $lead->taille) {
            $opportunite->taille = $lead->taille;
        }

        // Copier niveau d'intérêt
        if (!$opportunite->interet && $lead->interet) {
            $opportunite->interet = $lead->interet;
        }

        // Marquer la date de conversion
        if (!$opportunite->date_conversion_lead) {
            $opportunite->date_conversion_lead = now();
        }

        // Synchroniser budget
        if (!$opportunite->budget_estimatif && $lead->budget_estimatif) {
            $opportunite->budget_estimatif = $lead->budget_estimatif;
        }
    }

    /**
     * SYNCHRONISATION BIDIRECTIONNELLE VERS LEAD
     */
    private function syncToLead(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = Lead::find($opportunite->lead_id);

        if (!$lead) {
            return;
        }

        // Synchroniser l'état du lead selon l'étape de l'opportunité
        $syncMap = [
            'GAGNE' => 'GAGNE',
            'PERDU' => 'PERDU',
            'STANDBY' => 'STANDBY',
            'PROPOSITION' => 'PROPOSITION',
            'QUALIFIE' => 'QUALIFIE',
        ];

        $newEtatLead = $syncMap[$opportunite->etape_pipeline] ?? null;

        if ($newEtatLead && $lead->etat_lead !== $newEtatLead) {
            $lead->update([
                'etat_lead' => $newEtatLead,
                'raison_perte_id' => $opportunite->etape_pipeline === 'PERDU'
                    ? $opportunite->raison_perte_id
                    : null,
            ]);

            // Logger dans l'historique du lead
            \Asnec\Crm\App\Models\HistoriqueLead::log(
                $lead->id,
                'sync_from_opportunite',
                "État synchronisé depuis l'opportunité #{$opportunite->id}",
                [
                    'opportunite_id' => $opportunite->id,
                    'old_status' => $lead->getOriginal('etat_lead'),
                    'new_status' => $newEtatLead,
                ]
            );
        }

        // Synchroniser le budget final si l'opportunité est gagnée
        if ($opportunite->etape_pipeline === 'GAGNE' && $opportunite->budget_final) {
            $lead->update(['budget_valide' => $opportunite->budget_final]);
        }
    }

    /**
     * VALIDATIONS MÉTIER
     */
    private function validateBusinessRules(Opportunite $opportunite): void
    {
        // Validation 1 : budget_final obligatoire si GAGNE
        if ($opportunite->etape_pipeline === 'GAGNE' && !$opportunite->budget_final) {
            throw new Exception(
                "Le budget final est obligatoire pour une opportunité gagnée."
            );
        }

        // Validation 2 : raison_perte_id obligatoire si PERDU
        if ($opportunite->etape_pipeline === 'PERDU' && !$opportunite->raison_perte_id) {
            throw new Exception(
                "La raison de perte est obligatoire pour une opportunité perdue."
            );
        }

        // Validation 3 : date_cloture_reelle cohérente
        if ($opportunite->date_cloture_reelle) {
            if ($opportunite->date_cloture_reelle < $opportunite->date_creation) {
                throw new Exception(
                    "La date de clôture réelle ne peut pas être antérieure à la date de création."
                );
            }
        }

        // Validation 4 : date_cloture_prevue cohérente
        if ($opportunite->date_cloture_prevue < $opportunite->date_creation->toDateString()) {
            throw new Exception(
                "La date de clôture prévue ne peut pas être antérieure à la date de création."
            );
        }

        // Validation 5 : budget_estimatif positif
        if ($opportunite->budget_estimatif && $opportunite->budget_estimatif < 0) {
            throw new Exception("Le budget estimatif ne peut pas être négatif.");
        }

        // Validation 6 : budget_final positif
        if ($opportunite->budget_final && $opportunite->budget_final < 0) {
            throw new Exception("Le budget final ne peut pas être négatif.");
        }
    }
}
