<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\LeadContact;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Observers\Traits\UpdatesLeadInteraction;

class LeadContactObserver
{
    use UpdatesLeadInteraction;
    /**
     * Handle the LeadContact "created" event.
     */
    public function created(LeadContact $contact): void
    {
        $description = "Contact ajouté : " . trim("{$contact->prenom} {$contact->nom}");

        $details = [];
        if ($contact->fonction) {
            $details[] = "Fonction : " . $contact->fonction;
        }
        if ($contact->email) {
            $details[] = "Email : " . $contact->email;
        }
        if ($contact->telephone) {
            $details[] = "Tél : " . $contact->telephone;
        }
        if ($contact->mobile) {
            $details[] = "Mobile : " . $contact->mobile;
        }

        if (!empty($details)) {
            $description .= " - " . implode(", ", $details);
        }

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
                'telephone' => $contact->telephone,
                'mobile' => $contact->mobile,
                'fonction' => $contact->fonction,
            ]
        );

        // Mettre à jour date_derniere_interaction du lead
        $this->updateLeadLastInteraction($contact->lead_id);
    }

    /**
     * Handle the LeadContact "updated" event.
     */
    public function updated(LeadContact $contact): void
    {
        // Détecter les changements importants
        $description = "Contact modifié : " . trim("{$contact->prenom} {$contact->nom}");
        $changes = [];

        if ($contact->isDirty('nom') || $contact->isDirty('prenom')) {
            $changes[] = "Nom : " . trim("{$contact->prenom} {$contact->nom}");
        }
        if ($contact->isDirty('fonction')) {
            $changes[] = "Fonction : " . $contact->fonction;
        }
        if ($contact->isDirty('email')) {
            $changes[] = "Email : " . $contact->email;
        }
        if ($contact->isDirty('telephone')) {
            $changes[] = "Téléphone : " . $contact->telephone;
        }
        if ($contact->isDirty('mobile')) {
            $changes[] = "Mobile : " . $contact->mobile;
        }

        if (!empty($changes)) {
            $description .= " - " . implode(", ", $changes);
        }

        HistoriqueLead::log(
            $contact->lead_id,
            'contact_updated',
            $description,
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
                'nom' => $contact->nom,
                'prenom' => $contact->prenom,
                'changes' => $contact->getChanges(),
            ]
        );

        // Mettre à jour date_derniere_interaction du lead
        $this->updateLeadLastInteraction($contact->lead_id);
    }

    /**
     * Handle the LeadContact "deleted" event.
     */
    public function deleted(LeadContact $contact): void
    {
        $description = "Contact supprimé : " . trim("{$contact->prenom} {$contact->nom}");
        if ($contact->fonction) {
            $description .= " (" . $contact->fonction . ")";
        }

        HistoriqueLead::log(
            $contact->lead_id,
            'contact_deleted',
            $description,
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
                'nom' => $contact->nom,
                'prenom' => $contact->prenom,
                'email' => $contact->email,
                'fonction' => $contact->fonction,
            ]
        );

        // Mettre à jour date_derniere_interaction du lead
        $this->updateLeadLastInteraction($contact->lead_id);
    }
}

