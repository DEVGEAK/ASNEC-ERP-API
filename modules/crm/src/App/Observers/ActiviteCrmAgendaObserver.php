<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\ActiviteCrm;

class ActiviteCrmAgendaObserver
{
    /**
     * Handle the ActiviteCrm "created" event.
     */
    public function created(ActiviteCrm $activite): void
    {
        try {
            // Créer l'événement agenda correspondant
            $activite->createEvenementAgenda([
                'titre' => $activite->titre,
                'description' => $activite->description,
                'date_debut' => $activite->date_debut,
                'date_fin' => $activite->date_fin,
                'type' => 'activite',
                'statut' => strtolower($activite->statut),
                'priorite' => strtolower($activite->priorite),
                'user_id' => $activite->created_by ?? auth()->id(),
                'lead_id' => $activite->lead_id,
                'opportunite_id' => $activite->opportunite_id,
                'tiers_id' => $activite->tiers_id,
                'lieu' => $activite->lieu,
                'couleur' => '#3B82F6', // Bleu pour les activités
                'icone' => 'calendar',
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création de l\'événement agenda pour l\'activité: ' . $e->getMessage());
        }
    }

    /**
     * Handle the ActiviteCrm "updated" event.
     */
    public function updated(ActiviteCrm $activite): void
    {
        try {
            // Mettre à jour l'événement agenda correspondant
            $activite->updateEvenementAgenda([
                'titre' => $activite->titre,
                'description' => $activite->description,
                'date_debut' => $activite->date_debut,
                'date_fin' => $activite->date_fin,
                'statut' => strtolower($activite->statut),
                'priorite' => strtolower($activite->priorite),
                'lieu' => $activite->lieu,
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour de l\'événement agenda pour l\'activité: ' . $e->getMessage());
        }
    }

    /**
     * Handle the ActiviteCrm "deleted" event.
     */
    public function deleted(ActiviteCrm $activite): void
    {
        try {
            // Supprimer l'événement agenda correspondant
            $activite->deleteEvenementAgenda();
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'événement agenda pour l\'activité: ' . $e->getMessage());
        }
    }
}

