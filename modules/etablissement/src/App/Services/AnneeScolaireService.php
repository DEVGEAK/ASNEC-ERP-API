<?php

namespace Asnec\Etablissement\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Etablissement\App\Interfaces\AnneeScolaireInterface;
use Asnec\Etablissement\App\Models\AnneeScolaire;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnneeScolaireService implements AnneeScolaireInterface
{
    use AuthUserTrait;

    public $relations = ['department'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllAnneesScolaires(int $id = null): mixed
    {
        $departmentId = $this->getDepartmentId();
        $anneeScolaire = AnneeScolaire::with($this->relations)
            ->where('department_id', $departmentId);
        if ($id) {
            return $anneeScolaire->findOrFail($id);
        }
        return $anneeScolaire->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createAnneeScolaire(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                // Ajouter automatiquement le department_id de l'utilisateur connecté
                $data['department_id'] = $this->getDepartmentId();
                $anneeScolaire = AnneeScolaire::create($data);
                return $anneeScolaire->load($this->relations);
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
    public function updateAnneeScolaire(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $anneeScolaire = AnneeScolaire::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que l'année scolaire appartient au département de l'utilisateur
                if ($anneeScolaire->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette année scolaire');
                }
                
                // Ne pas permettre de modifier le department_id
                unset($data['department_id']);
                
                $anneeScolaire->update($data);
                return $anneeScolaire->load($this->relations);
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
    public function deleteAnneeScolaire(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $anneeScolaire = AnneeScolaire::findOrFail($id);
                $departmentId = $this->getDepartmentId();
                
                // Vérifier que l'année scolaire appartient au département de l'utilisateur
                if ($anneeScolaire->department_id !== $departmentId) {
                    throw new \Exception('Vous n\'avez pas accès à cette année scolaire');
                }
                
                return $anneeScolaire->delete();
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
    public function getAnneesScolairesByDepartment(int $departmentId): Collection
    {
        return AnneeScolaire::with($this->relations)
            ->where('department_id', $departmentId)
            ->get();
    }

    /**
     * @return Collection
     */
    public function getActiveAnneesScolaires(): Collection
    {
        $departmentId = $this->getDepartmentId();
        return AnneeScolaire::with($this->relations)
            ->where('department_id', $departmentId)
            ->where('status', true)
            ->get();
    }
}

