<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\OpportuniteContact;
use Asnec\Crm\App\Models\HistoriqueOpportunite;

class OpportuniteContactObserver
{
    /**
     * Handle the OpportuniteContact "created" event.
     */
    public function created(OpportuniteContact $contact): void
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

        if (!empty($details)) {
            $description .= " - " . implode(", ", $details);
        }

        HistoriqueOpportunite::log(
            $contact->opportunite_id,
            'contact_created',
            null,
            null,
            null,
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
                'description' => $description,
                'nom' => $contact->nom,
                'prenom' => $contact->prenom,
                'email' => $contact->email,
                'telephone' => $contact->telephone,
                'fonction' => $contact->fonction,
            ]
        );
    }

    /**
     * Handle the OpportuniteContact "updated" event.
     */
    public function updated(OpportuniteContact $contact): void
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
        if ($contact->isDirty('principal')) {
            $changes[] = $contact->principal ? "Défini comme contact principal" : "Retiré du statut principal";
        }

        if (!empty($changes)) {
            $description .= " - " . implode(", ", $changes);
        }

        HistoriqueOpportunite::log(
            $contact->opportunite_id,
            'contact_updated',
            null,
            null,
            null,
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
                'description' => $description,
                'nom' => $contact->nom,
                'prenom' => $contact->prenom,
                'changes' => $contact->getChanges(),
            ]
        );
    }

    /**
     * Handle the OpportuniteContact "deleted" event.
     */
    public function deleted(OpportuniteContact $contact): void
    {
        $description = "Contact supprimé : " . trim("{$contact->prenom} {$contact->nom}");
        if ($contact->fonction) {
            $description .= " (" . $contact->fonction . ")";
        }

        HistoriqueOpportunite::log(
            $contact->opportunite_id,
            'contact_deleted',
            null,
            null,
            null,
            [
                'entity_type' => 'contact',
                'entity_id' => $contact->id,
                'description' => $description,
                'nom' => $contact->nom,
                'prenom' => $contact->prenom,
                'email' => $contact->email,
                'fonction' => $contact->fonction,
            ]
        );
    }
}

