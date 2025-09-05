<?php

namespace Asnec\Budget\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budget\App\Interfaces\VersionPlanComptableInterface;
use Asnec\Budget\App\Models\VersionPlanComptable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class VersionPlanComptableService implements VersionPlanComptableInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllVersionPlanComptable(int $id = null): mixed
    {
        $versionPlanComptable = VersionPlanComptable::with($this->relations);
        if ($id) {
            return $versionPlanComptable->findOrFail($id);
        }
        return $versionPlanComptable->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createVersionPlanComptable(array $data): mixed
    {
        // Normaliser les données
        if (isset($data['status'])) {
            $data['status'] = $this->normalizeStatus($data['status']);
        }
        
        return VersionPlanComptable::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateVersionPlanComptable(array $data, int $id): mixed
    {
        // Normaliser les données
        if (isset($data['status'])) {
            $data['status'] = $this->normalizeStatus($data['status']);
        }
        
        $versionPlanComptable = VersionPlanComptable::findOrFail($id);
        $versionPlanComptable->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $versionPlanComptable;
    }

    /**
     * @param string $name
     * @return Collection
     */
    public function getVersionPlanComptableByName(string $name): Collection
    {
        try {
            return VersionPlanComptable::with($this->relations)
                ->byName($name)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $code
     * @return Collection
     */
    public function getVersionPlanComptableByCodeVersion(string $code): Collection
    {
        try {
            return VersionPlanComptable::with($this->relations)
                ->byCodeVersion($code)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $code
     * @return Collection
     */
    public function getVersionPlanComptableByCodeVersionSys(string $code): Collection
    {
        try {
            return VersionPlanComptable::with($this->relations)
                ->byCodeVersionSys($code)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les versions de plans comptables selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterVersionPlanComptable(array $filters = []): Collection
    {
        try {
            $query = VersionPlanComptable::with($this->relations);

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->byName($filters['name']);
            }

            // Filtrer par code version
            if (isset($filters['code_version_plan_comptable']) && !empty($filters['code_version_plan_comptable'])) {
                $query->byCodeVersion($filters['code_version_plan_comptable']);
            }

            // Filtrer par code version système
            if (isset($filters['code_version_plan_comptable_sys']) && !empty($filters['code_version_plan_comptable_sys'])) {
                $query->byCodeVersionSys($filters['code_version_plan_comptable_sys']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhere('code_version_plan_comptable', 'LIKE', "%{$search}%")
                      ->orWhere('code_version_plan_comptable_sys', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Normalise la valeur du statut
     * @param mixed $status
     * @return bool
     */
    private function normalizeStatus($status): bool
    {
        if (is_bool($status)) {
            return $status;
        }
        
        if (is_string($status)) {
            return in_array(strtolower($status), ['true', '1', 'actif', 'active']);
        }
        
        if (is_numeric($status)) {
            return (int)$status === 1;
        }
        
        return true; // Valeur par défaut
    }
}