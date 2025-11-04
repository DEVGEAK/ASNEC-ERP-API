<?php

namespace Asnec\Crm\App\Observers\Traits;

use Asnec\Crm\App\Models\Lead;

trait UpdatesLeadInteraction
{
    /**
     * Mettre à jour la date de dernière interaction du lead
     */
    protected function updateLeadLastInteraction(int $leadId): void
    {
        $lead = Lead::find($leadId);
        if ($lead) {
            $lead->date_derniere_interaction = now();
            $lead->saveQuietly(); // Sauvegarde sans déclencher les events pour éviter une boucle
        }
    }
}
