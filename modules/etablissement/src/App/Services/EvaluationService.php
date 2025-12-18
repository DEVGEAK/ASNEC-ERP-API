<?php

namespace Asnec\Etablissement\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Etablissement\App\Interfaces\EvaluationInterface;
use Asnec\Etablissement\App\Models\Evaluation;
use Asnec\Etablissement\App\Models\AnneeScolaire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EvaluationService implements EvaluationInterface
{
    use AuthUserTrait;

    public $relations = ['department', 'classe.niveau.cycle', 'matiere', 'enseignant.personne', 'anneeScolaire', 'periode'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllEvaluations(int $id = null): mixed
    {
        $departmentId = $this->getDepartmentId();
        
        // Récupérer l'année scolaire active pour ce département
        $activeAnneeScolaire = AnneeScolaire::where('department_id', $departmentId)
            ->where('status', true)
            ->first();

        if (!$activeAnneeScolaire) {
            return $id ? null : collect([]);
        }

        $evaluation = Evaluation::with($this->relations)
            ->where('department_id', $departmentId)
            ->where('annee_scolaire_id', $activeAnneeScolaire->id);
        
        if ($id) {
            return $evaluation->findOrFail($id);
        }
        
        return $evaluation->orderBy('date_evaluation', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createEvaluation(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $departmentId = $this->getDepartmentId();
                
                // Récupérer l'année scolaire active
                $activeAnneeScolaire = AnneeScolaire::where('status', true)->firstOrFail();
                
                // Ajouter automatiquement le department_id et l'année scolaire active
                $data['department_id'] = $departmentId;
                $data['annee_scolaire_id'] = $activeAnneeScolaire->id;
                
                $evaluation = Evaluation::create($data);
                return $evaluation->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateEvaluation(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $evaluation = Evaluation::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que l'évaluation appartient au département de l'utilisateur
                if ($evaluation->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette évaluation');
                }
                
                // Ne pas permettre de modifier le department_id et l'annee_scolaire_id
                unset($data['department_id']);
                unset($data['annee_scolaire_id']);
                
                $evaluation->update($data);
                return $evaluation->load($this->relations);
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
    public function deleteEvaluation(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $evaluation = Evaluation::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que l'évaluation appartient au département de l'utilisateur
                if ($evaluation->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette évaluation');
                }
                
                return $evaluation->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}

