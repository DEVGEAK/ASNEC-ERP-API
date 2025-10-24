<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\SuiviRelanceTiers;
use Asnec\Crm\App\Models\HistoriqueLead;

class SuiviRelanceTiersObserver
{
    /**
     * Handle the SuiviRelanceTiers "created" event.
     */
    public function created(SuiviRelanceTiers $relance): void
    {
        if ($relance->lead_id) {
            $description = "Relance créée";
            if ($relance->objet) {
                $description .= " : " . $relance->objet;
            }

            HistoriqueLead::log(
                $relance->lead_id,
                'relance_created',
                $description,
                [
                    'entity_type' => 'relance',
                    'entity_id' => $relance->id,
                    'objet' => $relance->objet,
                    'date_relance' => $relance->date_relance,
                ]
            );
        }
    }

    /**
     * Handle the SuiviRelanceTiers "updated" event.
     */
    public function updated(SuiviRelanceTiers $relance): void
    {
        if ($relance->lead_id) {
            HistoriqueLead::log(
                $relance->lead_id,
                'relance_updated',
                "Relance modifiée",
                [
                    'entity_type' => 'relance',
                    'entity_id' => $relance->id,
                ]
            );
        }
    }

    /**
     * Handle the SuiviRelanceTiers "deleted" event.
     */
    public function deleted(SuiviRelanceTiers $relance): void
    {
        if ($relance->lead_id) {
            HistoriqueLead::log(
                $relance->lead_id,
                'relance_deleted',
                "Relance supprimée",
                [
                    'entity_type' => 'relance',
                    'entity_id' => $relance->id,
                ]
            );
        }
    }
}

