<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\LeadContact;
use Asnec\Crm\App\Models\HistoriqueLead;

class LeadContactObserver
{
    /**
     * Handle the LeadContact "created" event.
     */
    public function created(LeadContact $contact): void
    {
        $description = "Contact ajouté : " . trim("{$contact->prenom} {$contact->nom}");

        HistoriqueLead::log(
            $contact->lead_id,
            'contact_created',
            $description,
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
                'nom' => $contact->nom,
                'prenom' => $contact->prenom,
                'email' => $contact->email,
            ]
        );
    }

    /**
     * Handle the LeadContact "updated" event.
     */
    public function updated(LeadContact $contact): void
    {
        HistoriqueLead::log(
            $contact->lead_id,
            'contact_updated',
            "Contact modifié : " . trim("{$contact->prenom} {$contact->nom}"),
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
            ]
        );
    }

    /**
     * Handle the LeadContact "deleted" event.
     */
    public function deleted(LeadContact $contact): void
    {
        HistoriqueLead::log(
            $contact->lead_id,
            'contact_deleted',
            "Contact supprimé",
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
            ]
        );
    }
}

