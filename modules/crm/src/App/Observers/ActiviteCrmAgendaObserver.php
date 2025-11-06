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
            // Ne créer l'événement que si l'activité est planifiée avec une date de début
            if (!$activite->date_debut) {
                return; // Pas de date de début, pas d'événement agenda
            }

            // Vérifier que le statut est planifié ou en cours
            $statutsValides = ['PLANIFIE', 'EN_COURS'];
            if (!in_array($activite->statut, $statutsValides)) {
                return; // Statut non planifié, pas d'événement agenda
            }

            // Créer l'événement agenda correspondant
            $activite->createEvenementAgenda([
                'titre' => $activite->titre ?? 'Activité sans titre',
                'description' => $activite->description,
                'date_debut' => $activite->date_debut,
                'date_fin' => $activite->date_fin,
                'type' => 'activite',
                'statut' => strtolower($activite->statut),
                'priorite' => strtolower($activite->priorite ?? 'NORMALE'),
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
            $statutsValides = ['PLANIFIE', 'EN_COURS'];
            $evenementExistant = $activite->evenementsAgenda()->first();

            // Si l'activité n'a plus de date de début ou n'est plus planifiée
            if (!$activite->date_debut || !in_array($activite->statut, $statutsValides)) {
                // Supprimer l'événement agenda s'il existe
                if ($evenementExistant) {
                    $activite->deleteEvenementAgenda();
                }
                return;
            }

            // Si l'événement existe, le mettre à jour
            if ($evenementExistant) {
                $activite->updateEvenementAgenda([
                    'titre' => $activite->titre ?? 'Activité sans titre',
                    'description' => $activite->description,
                    'date_debut' => $activite->date_debut,
                    'date_fin' => $activite->date_fin,
                    'statut' => strtolower($activite->statut),
                    'priorite' => strtolower($activite->priorite ?? 'NORMALE'),
                    'lieu' => $activite->lieu,
                ]);
            } else {
                // Si l'événement n'existe pas mais que l'activité est maintenant planifiée, le créer
                $this->created($activite);
            }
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

