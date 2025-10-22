<?php

namespace Asnec\Referentiels\App\Interfaces;

interface NoteInterface
{
    public function getAllNotes();
    public function getNote(int $id);
    public function getNotesByTiers(int $tiersId);
    public function getNotesByOpportunite(int $opportuniteId);
    public function getNotesByLead(int $leadId);
    public function createNote(array $data);
    public function updateNote(array $data, int $id);
    public function deleteNote(int $id);
}

