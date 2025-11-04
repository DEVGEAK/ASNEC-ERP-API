<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Observers\Traits\UpdatesLeadInteraction;

class SuiviRelanceTiersObserver
{
    use UpdatesLeadInteraction;
    /**
     * Handle the SuiviRelanceTiers "created" event.
     */
    public function created(SuiviRelanceTiers $relance): void
    {
        if ($relance->lead_id) {
            // Construction de la description détaillée
            $description = "Relance créée";

            $details = [];
            if ($relance->objet) {
                $details[] = "Objet : " . $relance->objet;
            }
            if ($relance->description) {
                $details[] = "Description : " . (strlen($relance->description) > 100
                    ? substr($relance->description, 0, 100) . "..."
                    : $relance->description);
            }
            if ($relance->date_prevue) {
                $details[] = "Date prévue : " . date('d/m/Y', strtotime($relance->date_prevue));
            }
            if ($relance->statut) {
                $details[] = "Statut : " . $relance->statut;
            }
            if ($relance->priorite) {
                $details[] = "Priorité : " . $relance->priorite;
            }
            if ($relance->canal_communication) {
                $details[] = "Canal : " . $relance->canal_communication;
            }

            if (!empty($details)) {
                $description .= " - " . implode(", ", $details);
            }

            HistoriqueLead::log(
                $relance->lead_id,
                'relance_created',
                $description,
                [
                    'entity_type' => 'relance',
                    'entity_id' => $relance->id,
                    'objet' => $relance->objet,
                    'description' => $relance->description,
                    'date_prevue' => $relance->date_prevue,
                    'statut' => $relance->statut,
                    'priorite' => $relance->priorite,
                    'canal_communication' => $relance->canal_communication,
                    'commentaire' => $relance->commentaire,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($relance->lead_id);
        }
    }

    /**
     * Handle the SuiviRelanceTiers "updated" event.
     */
    public function updated(SuiviRelanceTiers $relance): void
    {
        if ($relance->lead_id) {
            // Détecter les changements importants
            $description = "Relance modifiée";
            $changes = [];

            if ($relance->isDirty('objet')) {
                $changes[] = "Objet : " . $relance->objet;
            }
            if ($relance->isDirty('description')) {
                $changes[] = "Description mise à jour";
            }
            if ($relance->isDirty('statut')) {
                $changes[] = "Statut : " . $relance->getOriginal('statut') . " → " . $relance->statut;
            }
            if ($relance->isDirty('priorite')) {
                $changes[] = "Priorité : " . $relance->getOriginal('priorite') . " → " . $relance->priorite;
            }
            if ($relance->isDirty('date_prevue')) {
                $changes[] = "Date prévue : " . date('d/m/Y', strtotime($relance->date_prevue));
            }
            if ($relance->isDirty('date_realisee') && $relance->date_realisee) {
                $changes[] = "Date réalisée : " . date('d/m/Y', strtotime($relance->date_realisee));
            }

            if (!empty($changes)) {
                $description .= " - " . implode(", ", $changes);
            }

            HistoriqueLead::log(
                $relance->lead_id,
                'relance_updated',
                $description,
                [
                    'entity_type' => 'relance',
                    'entity_id' => $relance->id,
                    'objet' => $relance->objet,
                    'statut' => $relance->statut,
                    'priorite' => $relance->priorite,
                    'changes' => $relance->getChanges(),
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($relance->lead_id);
        }
    }

    /**
     * Handle the SuiviRelanceTiers "deleted" event.
     */
    public function deleted(SuiviRelanceTiers $relance): void
    {
        if ($relance->lead_id) {
            $description = "Relance supprimée";
            if ($relance->objet) {
                $description .= " : " . $relance->objet;
            }
            if ($relance->date_prevue) {
                $description .= " (Date prévue : " . date('d/m/Y', strtotime($relance->date_prevue)) . ")";
            }

            HistoriqueLead::log(
                $relance->lead_id,
                'relance_deleted',
                $description,
                [
                    'entity_type' => 'relance',
                    'entity_id' => $relance->id,
                    'objet' => $relance->objet,
                    'description' => $relance->description,
                    'statut' => $relance->statut,
                    'date_prevue' => $relance->date_prevue,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($relance->lead_id);
        }
    }
}

