<?php

namespace Asnec\Etablissement\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Etablissement\App\Interfaces\ClasseInterface;
use Asnec\Etablissement\App\Models\Classe;
use Asnec\Etablissement\App\Models\Inscription;
use Asnec\Etablissement\App\Models\AnneeScolaire;
use Asnec\Etablissement\App\Models\Eleve;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClasseService implements ClasseInterface
{
    use AuthUserTrait;

    public $relations = ['department', 'niveau.cycle'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllClasses(int $id = null): mixed
    {
        $departmentId = $this->getDepartmentId();
        $classe = Classe::with($this->relations)
            ->where('department_id', $departmentId);
        if ($id) {
            return $classe->findOrFail($id);
        }
        return $classe->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createClasse(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                // Ajouter automatiquement le department_id de l'utilisateur connecté
                $data['department_id'] = $this->getDepartmentId();
                $classe = Classe::create($data);
                return $classe->load($this->relations);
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
    public function updateClasse(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $classe = Classe::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que la classe appartient au département de l'utilisateur
                if ($classe->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette classe');
                }
                
                // Ne pas permettre de modifier le department_id
                unset($data['department_id']);
                
                $classe->update($data);
                return $classe->load($this->relations);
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
    public function deleteClasse(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $classe = Classe::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que la classe appartient au département de l'utilisateur
                if ($classe->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette classe');
                }
                
                return $classe->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $departmentId
     * @return Collection
     */
    public function getClassesByDepartment(int $departmentId): Collection
    {
        return Classe::with($this->relations)
            ->where('department_id', $departmentId)
            ->get();
    }

    /**
     * @param int $niveauId
     * @return Collection
     */
    public function getClassesByNiveau(int $niveauId): Collection
    {
        return Classe::with($this->relations)
            ->where('niveau_id', $niveauId)
            ->get();
    }

    /**
     * @return Collection
     */
    public function getActiveClasses(): Collection
    {
        $departmentId = $this->getDepartmentId();
        return Classe::with($this->relations)
            ->where('department_id', $departmentId)
            ->where('status', true)
            ->get();
    }

    /**
     * Récupère les élèves d'une classe pour l'année scolaire active
     * @param int $classeId
     * @return Collection
     */
    public function getElevesByClasse(int $classeId): Collection
    {
        $departmentId = $this->getDepartmentId();
        
        // Vérifier que la classe appartient au département de l'utilisateur
        $classe = Classe::where('department_id', $departmentId)
            ->findOrFail($classeId);
        
        // Récupérer l'année scolaire active
        $anneeScolaireActive = AnneeScolaire::where('department_id', $departmentId)
            ->where('status', true)
            ->first();
        
        if (!$anneeScolaireActive) {
            return collect([]);
        }
        
        // Récupérer les inscriptions de cette classe pour l'année scolaire active
        $inscriptions = Inscription::where('classe_id', $classeId)
            ->where('annee_scolaire_id', $anneeScolaireActive->id)
            ->where('department_id', $departmentId)
            ->with(['eleve.etablissement'])
            ->get();
        
        // Extraire les élèves uniques depuis les inscriptions
        $eleves = $inscriptions->map(function ($inscription) {
            return $inscription->eleve;
        })->filter()->unique('id')->values();
        
        return $eleves;
    }
}

