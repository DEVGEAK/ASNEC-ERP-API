<?php

namespace Asnec\Etablissement\App\Interfaces;

interface NoteInterface
{
    public function getNotesByEvaluation(int $evaluationId): mixed;
    public function upsertNote(array $data): mixed;
    public function deleteNote(int $id): bool;
}

