<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Note;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Models\HistoriqueOpportunite;
use Asnec\Crm\App\Observers\Traits\UpdatesLeadInteraction;

class NoteObserver
{
    use UpdatesLeadInteraction;
    /**
     * Handle the Note "created" event.
     */
    public function created(Note $note): void
    {
        $description = "Note ajoutée";
        $noteContent = $note->contenu ?? $note->content ?? '';
        $noteTitre = $note->titre ?? '';
        
        if ($noteTitre) {
            $description .= " : " . $noteTitre;
        } elseif (strlen($noteContent) > 50) {
            $description .= " : " . substr($noteContent, 0, 50) . "...";
        } else {
            $description .= " : " . $noteContent;
        }

        // Logger pour les leads
        if ($note->entity_type === 'lead' && $note->entity_id) {
            HistoriqueLead::log(
                $note->entity_id,
                'note_created',
                $description,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'titre' => $noteTitre,
                    'contenu' => $noteContent,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($note->entity_id);
        }

        // Logger pour les opportunités
        if ($note->entity_type === 'opportunite' && $note->entity_id) {
            HistoriqueOpportunite::log(
                $note->entity_id,
                'note_created',
                null,
                null,
                null,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'description' => $description,
                    'titre' => $noteTitre,
                    'contenu' => $noteContent,
                ]
            );
        }
    }

    /**
     * Handle the Note "updated" event.
     */
    public function updated(Note $note): void
    {
        $description = "Note modifiée";
        $noteContent = $note->contenu ?? $note->content ?? '';
        $noteTitre = $note->titre ?? '';

        if ($note->isDirty('titre') || $note->isDirty('contenu') || $note->isDirty('content')) {
            if ($noteTitre) {
                $description .= " : " . $noteTitre;
            } elseif (strlen($noteContent) > 50) {
                $description .= " : " . substr($noteContent, 0, 50) . "...";
            } else {
                $description .= " : " . $noteContent;
            }
        }

        // Logger pour les leads
        if ($note->entity_type === 'lead' && $note->entity_id) {
            HistoriqueLead::log(
                $note->entity_id,
                'note_updated',
                $description,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'titre' => $noteTitre,
                    'contenu' => $noteContent,
                    'changes' => $note->getChanges(),
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($note->entity_id);
        }

        // Logger pour les opportunités
        if ($note->entity_type === 'opportunite' && $note->entity_id) {
            HistoriqueOpportunite::log(
                $note->entity_id,
                'note_updated',
                null,
                null,
                null,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'description' => $description,
                    'titre' => $noteTitre,
                    'contenu' => $noteContent,
                    'changes' => $note->getChanges(),
                ]
            );
        }
    }

    /**
     * Handle the Note "deleted" event.
     */
    public function deleted(Note $note): void
    {
        $description = "Note supprimée";
        $noteContent = $note->contenu ?? $note->content ?? '';
        $noteTitre = $note->titre ?? '';
        
        if ($noteTitre) {
            $description .= " : " . $noteTitre;
        } elseif (strlen($noteContent) > 50) {
            $description .= " : " . substr($noteContent, 0, 50) . "...";
        } else {
            $description .= " : " . $noteContent;
        }

        // Logger pour les leads
        if ($note->entity_type === 'lead' && $note->entity_id) {
            HistoriqueLead::log(
                $note->entity_id,
                'note_deleted',
                $description,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'titre' => $noteTitre,
                    'contenu' => $noteContent,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($note->entity_id);
        }

        // Logger pour les opportunités
        if ($note->entity_type === 'opportunite' && $note->entity_id) {
            HistoriqueOpportunite::log(
                $note->entity_id,
                'note_deleted',
                null,
                null,
                null,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'description' => $description,
                    'titre' => $noteTitre,
                    'contenu' => $noteContent,
                ]
            );
        }
    }
}

