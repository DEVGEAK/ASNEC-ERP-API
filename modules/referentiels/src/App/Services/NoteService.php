<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\NoteInterface;
use Asnec\Referentiels\App\Models\Note;

class NoteService implements NoteInterface
{
    use AuthUserTrait;

    public function getAllNotes()
    {
        return Note::with(['tiers', 'opportunite', 'lead', 'created_by', 'updated_by'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getNote(int $id)
    {
        return Note::with(['tiers', 'opportunite', 'lead', 'created_by', 'updated_by'])
            ->findOrFail($id);
    }

    public function getNotesByTiers(int $tiersId)
    {
        return Note::with(['created_by', 'updated_by'])
            ->where('tiers_id', $tiersId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getNotesByOpportunite(int $opportuniteId)
    {
        return Note::with(['created_by', 'updated_by'])
            ->where('opportunite_id', $opportuniteId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getNotesByLead(int $leadId)
    {
        return Note::with(['created_by', 'updated_by'])
            ->where('lead_id', $leadId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function createNote(array $data)
    {
        $noteData = array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]);

        return Note::create($noteData);
    }

    public function updateNote(array $data, int $id)
    {
        $note = Note::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]);

        $note->update($updateData);

        return $note->fresh(['tiers', 'opportunite', 'lead', 'created_by', 'updated_by']);
    }

    public function deleteNote(int $id)
    {
        $note = Note::findOrFail($id);
        $note->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $note->delete();

        return $note;
    }
}

