<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\ActiviteCrm;
use Asnec\Crm\App\Models\HistoriqueLead;

class ActiviteCrmObserver
{
    /**
     * Handle the ActiviteCrm "created" event.
     */
    public function created(ActiviteCrm $activite): void
    {
        if ($activite->lead_id) {
            $description = "Activité créée : " . ($activite->titre ?? 'Sans titre');

            HistoriqueLead::log(
                $activite->lead_id,
                'activite_created',
                $description,
                [
                    'entity_type' => 'activite',
                    'entity_id' => $activite->id,
                    'titre' => $activite->titre,
                    'type_activite_id' => $activite->type_activite_id,
                ]
            );
        }
    }

    /**
     * Handle the ActiviteCrm "updated" event.
     */
    public function updated(ActiviteCrm $activite): void
    {
        if ($activite->lead_id) {
            HistoriqueLead::log(
                $activite->lead_id,
                'activite_updated',
                "Activité modifiée : " . ($activite->titre ?? 'Sans titre'),
                [
                    'entity_type' => 'activite',
                    'entity_id' => $activite->id,
                ]
            );
        }
    }

    /**
     * Handle the ActiviteCrm "deleted" event.
     */
    public function deleted(ActiviteCrm $activite): void
    {
        if ($activite->lead_id) {
            HistoriqueLead::log(
                $activite->lead_id,
                'activite_deleted',
                "Activité supprimée",
                [
                    'entity_type' => 'activite',
                    'entity_id' => $activite->id,
                ]
            );
        }
    }
}

