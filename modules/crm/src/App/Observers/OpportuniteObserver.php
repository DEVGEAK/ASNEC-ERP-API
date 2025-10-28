<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Opportunite;
use Asnec\Crm\App\Models\HistoriqueOpportunite;

class OpportuniteObserver
{
    /**
     * Handle the Opportunite "created" event.
     */
    public function created(Opportunite $opportunite): void
    {
        // Logger la création dans l'historique
        HistoriqueOpportunite::log(
            $opportunite->id,
            'creation',
            null,
            null,
            null,
            [
                'message' => 'Opportunité créée',
                'etape' => $opportunite->etape_pipeline,
                'montant' => $opportunite->montant_previsionnel
            ]
        );
    }

    /**
     * Handle the Opportunite "updated" event.
     */
    public function updated(Opportunite $opportunite): void
    {
        // Détecter les changements significatifs
        if ($opportunite->isDirty('etape_pipeline')) {
            $ancienneEtape = $opportunite->getOriginal('etape_pipeline');
            $nouvelleEtape = $opportunite->etape_pipeline;

            HistoriqueOpportunite::log(
                $opportunite->id,
                'changement_etape',
                'etape_pipeline',
                $ancienneEtape,
                $nouvelleEtape,
                [
                    'probabilite' => $opportunite->probabilite
                ]
            );

            // Si l'opportunité est gagnée ou perdue, enregistrer la date de clôture
            if (in_array($nouvelleEtape, ['GAGNE', 'PERDU']) && !$opportunite->date_cloture_reelle) {
                $opportunite->date_cloture_reelle = now();
                $opportunite->saveQuietly(); // Sauvegarder sans déclencher l'observer à nouveau
            }

            // Synchroniser l'état et les montants avec le lead
            $this->synchroniserLeadDepuisOpportunite($opportunite);
        }

        // Logger les changements de montant
        if ($opportunite->isDirty('montant_previsionnel')) {
            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification',
                'montant_previsionnel',
                $opportunite->getOriginal('montant_previsionnel'),
                $opportunite->montant_previsionnel
            );

            // Synchroniser avec le lead
            $this->synchroniserLeadDepuisOpportunite($opportunite);
        }

        if ($opportunite->isDirty('montant_final')) {
            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification',
                'montant_final',
                $opportunite->getOriginal('montant_final'),
                $opportunite->montant_final
            );

            // Synchroniser avec le lead si opportunité gagnée
            if ($opportunite->etape_pipeline === 'GAGNE') {
                $this->synchroniserLeadDepuisOpportunite($opportunite);
            }
        }

        // Logger les changements de priorité
        if ($opportunite->isDirty('priorite')) {
            HistoriqueOpportunite::log(
                $opportunite->id,
                'modification',
                'priorite',
                $opportunite->getOriginal('priorite'),
                $opportunite->priorite
            );
        }
    }

    /**
     * Handle the Opportunite "deleted" event.
     */
    public function deleted(Opportunite $opportunite): void
    {
        HistoriqueOpportunite::log(
            $opportunite->id,
            'suppression',
            null,
            null,
            null,
            [
                'message' => 'Opportunité supprimée',
                'etape_finale' => $opportunite->etape_pipeline,
                'montant' => $opportunite->montant_previsionnel
            ]
        );
    }

    /**
     * Synchroniser le lead associé avec les données de l'opportunité
     */
    private function synchroniserLeadDepuisOpportunite(Opportunite $opportunite): void
    {
        if (!$opportunite->lead_id) {
            return;
        }

        $lead = $opportunite->lead;
        if (!$lead) {
            return;
        }

        // Mettre à jour l'état du lead en fonction de l'état de l'opportunité
        switch ($opportunite->etape_pipeline) {
            case 'QUALIFIE':
            case 'PROPOSITION':
            case 'NEGOCIATION':
                // Si le lead n'est pas déjà à un état plus avancé
                if (!in_array($lead->etat_lead, ['QUALIFIE', 'GAGNE'])) {
                    $lead->etat_lead = 'QUALIFIE';
                }
                break;
            
            case 'GAGNE':
                $lead->etat_lead = 'GAGNE';
                // Mettre à jour le montant final
                if ($opportunite->montant_final) {
                    $lead->montant_final = $opportunite->montant_final;
                }
                break;
            
            case 'PERDU':
                // Ne pas changer l'état du lead si l'opportunité est perdue
                // car il peut y avoir d'autres opportunités sur ce lead
                break;
            
            case 'STANDBY':
                // Ne rien faire pour standby
                break;
        }

        // Toujours synchroniser le montant prévisionnel
        $lead->montant_previsionnel = $opportunite->montant_previsionnel;

        // Sauvegarder sans déclencher les observers du lead
        $lead->saveQuietly();
    }
}

