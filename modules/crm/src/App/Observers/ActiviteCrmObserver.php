<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Observers\Traits\UpdatesLeadInteraction;

class ActiviteCrmObserver
{
    use UpdatesLeadInteraction;

    /**
     * Handle the ActiviteCrm "created" event.
     */
    public function created(ActiviteCrm $activite): void
    {
        if ($activite->lead_id) {
            // Construction de la description détaillée
            $description = "Activité créée : " . ($activite->titre ?? 'Sans titre');

            $details = [];
            if ($activite->description) {
                $details[] = "Description : " . (strlen($activite->description) > 100
                    ? substr($activite->description, 0, 100) . "..."
                    : $activite->description);
            }
            if ($activite->date_debut) {
                $details[] = "Début : " . date('d/m/Y H:i', strtotime($activite->date_debut));
            }
            if ($activite->date_echeance) {
                $details[] = "Échéance : " . date('d/m/Y', strtotime($activite->date_echeance));
            }
            if ($activite->statut) {
                $details[] = "Statut : " . $activite->statut;
            }
            if ($activite->priorite) {
                $details[] = "Priorité : " . $activite->priorite;
            }
            if ($activite->typeActivite) {
                $details[] = "Type : " . $activite->typeActivite->libelle;
            }

            if (!empty($details)) {
                $description .= " - " . implode(", ", $details);
            }

            HistoriqueLead::log(
                $activite->lead_id,
                'activite_created',
                $description,
                [
                    'entity_type' => 'activite',
                    'entity_id' => $activite->id,
                    'titre' => $activite->titre,
                    'description' => $activite->description,
                    'type_activite_id' => $activite->type_activites_tiers_id,
                    'date_debut' => $activite->date_debut,
                    'date_echeance' => $activite->date_echeance,
                    'statut' => $activite->statut,
                    'priorite' => $activite->priorite,
                    'lieu' => $activite->lieu,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($activite->lead_id);
        }
    }

    /**
     * Handle the ActiviteCrm "updated" event.
     */
    public function updated(ActiviteCrm $activite): void
    {
        if ($activite->lead_id) {
            // Détecter les changements importants
            $description = "Activité modifiée : " . ($activite->titre ?? 'Sans titre');
            $changes = [];

            if ($activite->isDirty('titre')) {
                $changes[] = "Titre : " . $activite->titre;
            }
            if ($activite->isDirty('description')) {
                $changes[] = "Description mise à jour";
            }
            if ($activite->isDirty('statut')) {
                $changes[] = "Statut : " . $activite->getOriginal('statut') . " → " . $activite->statut;
            }
            if ($activite->isDirty('priorite')) {
                $changes[] = "Priorité : " . $activite->getOriginal('priorite') . " → " . $activite->priorite;
            }
            if ($activite->isDirty('date_debut')) {
                $changes[] = "Date début : " . date('d/m/Y H:i', strtotime($activite->date_debut));
            }
            if ($activite->isDirty('date_echeance')) {
                $changes[] = "Échéance : " . date('d/m/Y', strtotime($activite->date_echeance));
            }
            if ($activite->isDirty('date_fin') && $activite->date_fin) {
                $changes[] = "Date fin : " . date('d/m/Y H:i', strtotime($activite->date_fin));
            }

            if (!empty($changes)) {
                $description .= " - " . implode(", ", $changes);
            }

            HistoriqueLead::log(
                $activite->lead_id,
                'activite_updated',
                $description,
                [
                    'entity_type' => 'activite',
                    'entity_id' => $activite->id,
                    'titre' => $activite->titre,
                    'statut' => $activite->statut,
                    'priorite' => $activite->priorite,
                    'changes' => $activite->getChanges(),
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($activite->lead_id);
        }
    }

    /**
     * Handle the ActiviteCrm "deleted" event.
     */
    public function deleted(ActiviteCrm $activite): void
    {
        if ($activite->lead_id) {
            $description = "Activité supprimée";
            if ($activite->titre) {
                $description .= " : " . $activite->titre;
            }
            if ($activite->date_debut) {
                $description .= " (Date : " . date('d/m/Y', strtotime($activite->date_debut)) . ")";
            }

            HistoriqueLead::log(
                $activite->lead_id,
                'activite_deleted',
                $description,
                [
                    'entity_type' => 'activite',
                    'entity_id' => $activite->id,
                    'titre' => $activite->titre,
                    'description' => $activite->description,
                    'statut' => $activite->statut,
                    'date_debut' => $activite->date_debut,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($activite->lead_id);
        }
    }
}

