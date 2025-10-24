<?php

namespace Asnec\Crm\App\Observers;

use Asnec\Crm\App\Models\Note;
use Asnec\Crm\App\Models\HistoriqueLead;

class NoteObserver
{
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
        }
    }

    /**
     * Handle the Note "updated" event.
     */
    public function updated(Note $note): void
    {
        if ($note->entity_type === 'lead' && $note->entity_id) {
            HistoriqueLead::log(
                $note->entity_id,
                'note_updated',
                "Note modifiée",
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                ]
            );
        }
    }

    /**
     * Handle the Note "deleted" event.
     */
    public function deleted(Note $note): void
    {
        if ($note->entity_type === 'lead' && $note->entity_id) {
            HistoriqueLead::log(
                $note->entity_id,
                'note_deleted',
                "Note supprimée",
                [
                    'entity_type' => 'note',
                    'entity_id' => $note->id,
                ]
            );
        }
    }
}

