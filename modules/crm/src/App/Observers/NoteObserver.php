<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Note;
use Asnec\Crm\App\Models\HistoriqueLead;
use Asnec\Crm\App\Observers\Traits\UpdatesLeadInteraction;

class NoteObserver
{
    use UpdatesLeadInteraction;
    /**
     * Handle the Note "created" event.
     */
    public function created(Note $note): void
    {
        if ($note->entity_type === 'lead' && $note->entity_id) {
            $description = "Note ajoutée";
            if (strlen($note->content) > 50) {
                $description .= " : " . substr($note->content, 0, 50) . "...";
            } else {
                $description .= " : " . $note->content;
            }

            HistoriqueLead::log(
                $note->entity_id,
                'note_created',
                $description,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'content' => $note->content,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($note->entity_id);
        }
    }

    /**
     * Handle the Note "updated" event.
     */
    public function updated(Note $note): void
    {
        if ($note->entity_type === 'lead' && $note->entity_id) {
            $description = "Note modifiée";

            if ($note->isDirty('content')) {
                if (strlen($note->content) > 50) {
                    $description .= " : " . substr($note->content, 0, 50) . "...";
                } else {
                    $description .= " : " . $note->content;
                }
            }

            HistoriqueLead::log(
                $note->entity_id,
                'note_updated',
                $description,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'content' => $note->content,
                    'changes' => $note->getChanges(),
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($note->entity_id);
        }
    }

    /**
     * Handle the Note "deleted" event.
     */
    public function deleted(Note $note): void
    {
        if ($note->entity_type === 'lead' && $note->entity_id) {
            $description = "Note supprimée";
            if (strlen($note->content) > 50) {
                $description .= " : " . substr($note->content, 0, 50) . "...";
            } else {
                $description .= " : " . $note->content;
            }

            HistoriqueLead::log(
                $note->entity_id,
                'note_deleted',
                $description,
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                    'content' => $note->content,
                ]
            );

            // Mettre à jour date_derniere_interaction du lead
            $this->updateLeadLastInteraction($note->entity_id);
        }
    }
}

