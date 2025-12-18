<?php

namespace Asnec\Etablissement\App\Services;

use Asnec\Etablissement\App\Interfaces\NoteInterface;
use Asnec\Etablissement\App\Models\Note;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NoteService implements NoteInterface
{
    public $relations = ['eleve', 'evaluation'];

    /**
     * @param int $evaluationId
     * @return mixed
     */
    public function getNotesByEvaluation(int $evaluationId): mixed
    {
        return Note::with($this->relations)
            ->where('evaluation_id', $evaluationId)
            ->orderBy('eleve_id')
            ->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function upsertNote(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                // Chercher si une note existe déjà pour cette évaluation et cet élève
                $note = Note::where('evaluation_id', $data['evaluation_id'])
                    ->where('eleve_id', $data['eleve_id'])
                    ->first();
                
                if ($note) {
                    // Mettre à jour la note existante
                    $note->update([
                        'note' => $data['note'] ?? null,
                        'absence' => $data['absence'] ?? false,
                        'justifiee' => $data['justifiee'] ?? false,
                        'observation' => $data['observation'] ?? null,
                    ]);
                } else {
                    // Créer une nouvelle note
                    $note = Note::create([
                        'evaluation_id' => $data['evaluation_id'],
                        'eleve_id' => $data['eleve_id'],
                        'note' => $data['note'] ?? null,
                        'absence' => $data['absence'] ?? false,
                        'justifiee' => $data['justifiee'] ?? false,
                        'observation' => $data['observation'] ?? null,
                    ]);
                }
                
                return $note->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deleteNote(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $note = Note::findOrFail($id);
                return $note->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}

