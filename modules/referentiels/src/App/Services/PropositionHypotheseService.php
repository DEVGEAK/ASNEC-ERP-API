<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\PropositionHypotheseInterface;
use Asnec\Referentiels\App\Models\PropositionHypothese;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PropositionHypotheseService implements PropositionHypotheseInterface
{
    public array $relations = ['pathologie', 'symptomes'];

    public function getAllPropositionHypotheses(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting proposition hypothese', ['id' => $id]);

            $query = PropositionHypothese::with($this->relations);
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createPropositionHypothese(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating proposition hypothese', ['data' => $data]);

            $propositionHypothese = PropositionHypothese::create([
                'nom' => $data['nom'],
                'pathologie_id' => $data['pathologie_id'],
                'type_presomption' => $data['type_presomption'] ?? 'MOYENNE',
                'score_seuil' => $data['score_seuil'] ?? 2.00,
                'actif' => $data['actif'] ?? true,
            ]);

            // Attacher les symptômes avec leurs données pivot
            if (isset($data['symptomes']) && is_array($data['symptomes'])) {
                $symptomesData = [];
                foreach ($data['symptomes'] as $symptome) {
                    $symptomeId = is_array($symptome) ? $symptome['symptome_id'] : $symptome;
                    $symptomesData[$symptomeId] = [
                        'poids' => is_array($symptome) ? ($symptome['poids'] ?? 1.00) : 1.00,
                        'presence_obligatoire' => is_array($symptome) ? ($symptome['presence_obligatoire'] ?? false) : false,
                        'ordre_importance' => is_array($symptome) ? ($symptome['ordre_importance'] ?? 0) : 0,
                        'commentaire' => is_array($symptome) ? ($symptome['commentaire'] ?? null) : null,
                    ];
                }
                $propositionHypothese->symptomes()->attach($symptomesData);
            }

            DB::commit();
            return $propositionHypothese->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updatePropositionHypothese(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating proposition hypothese', [
                'id' => $id,
                'data' => $data
            ]);

            $propositionHypothese = PropositionHypothese::findOrFail($id);

            $propositionHypothese->update([
                'nom' => $data['nom'],
                'pathologie_id' => $data['pathologie_id'],
                'type_presomption' => $data['type_presomption'] ?? $propositionHypothese->type_presomption,
                'score_seuil' => $data['score_seuil'] ?? $propositionHypothese->score_seuil,
                'actif' => $data['actif'] ?? $propositionHypothese->actif,
            ]);

            // Synchroniser les symptômes
            if (isset($data['symptomes'])) {
                $symptomesData = [];
                foreach ($data['symptomes'] as $symptome) {
                    $symptomeId = is_array($symptome) ? $symptome['symptome_id'] : $symptome;
                    $symptomesData[$symptomeId] = [
                        'poids' => is_array($symptome) ? ($symptome['poids'] ?? 1.00) : 1.00,
                        'presence_obligatoire' => is_array($symptome) ? ($symptome['presence_obligatoire'] ?? false) : false,
                        'ordre_importance' => is_array($symptome) ? ($symptome['ordre_importance'] ?? 0) : 0,
                        'commentaire' => is_array($symptome) ? ($symptome['commentaire'] ?? null) : null,
                    ];
                }
                $propositionHypothese->symptomes()->sync($symptomesData);
            }

            DB::commit();
            return $propositionHypothese->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deletePropositionHypothese(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting proposition hypothese', ['id' => $id]);

            $propositionHypothese = PropositionHypothese::findOrFail($id);
            $result = $propositionHypothese->delete();

            Log::channel('asnec-health')->info('Proposition hypothese deleted', [
                'id' => $id,
                'result' => $result
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
