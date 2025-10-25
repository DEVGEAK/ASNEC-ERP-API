<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\SuiviRelanceTiers;

class SuiviRelanceTiersAgendaObserver
{
    /**
     * Handle the SuiviRelanceTiers "created" event.
     */
    public function created(SuiviRelanceTiers $relance): void
    {
        try {
            // Créer l'événement agenda correspondant
            $relance->createEvenementAgenda([
                'titre' => $relance->objetRelance->name ?? 'Relance',
                'description' => $relance->contenu_echange,
                'date_debut' => $relance->date_prevue . ' 09:00:00', // Heure par défaut
                'date_fin' => null,
                'type' => 'relance',
                'statut' => strtolower($relance->statut),
                'priorite' => strtolower($relance->priorite),
                'user_id' => $relance->created_by ?? auth()->id(),
                'lead_id' => $relance->lead_id,
                'opportunite_id' => $relance->opportunite_id,
                'tiers_id' => $relance->tiers_id,
                'couleur' => '#F59E0B', // Orange pour les relances
                'icone' => 'bell',
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création de l\'événement agenda pour la relance: ' . $e->getMessage());
        }
    }

    /**
     * Handle the SuiviRelanceTiers "updated" event.
     */
    public function updated(SuiviRelanceTiers $relance): void
    {
        try {
            // Mettre à jour l'événement agenda correspondant
            $relance->updateEvenementAgenda([
                'titre' => $relance->objetRelance->name ?? 'Relance',
                'description' => $relance->contenu_echange,
                'date_debut' => $relance->date_prevue . ' 09:00:00',
                'statut' => strtolower($relance->statut),
                'priorite' => strtolower($relance->priorite),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la mise à jour de l\'événement agenda pour la relance: ' . $e->getMessage());
        }
    }

    /**
     * Handle the SuiviRelanceTiers "deleted" event.
     */
    public function deleted(SuiviRelanceTiers $relance): void
    {
        try {
            // Supprimer l'événement agenda correspondant
            $relance->deleteEvenementAgenda();
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la suppression de l\'événement agenda pour la relance: ' . $e->getMessage());
        }
    }
}

