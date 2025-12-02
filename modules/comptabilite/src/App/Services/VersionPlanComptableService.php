<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\IVersionPlanComptableService;
use Asnec\Comptabilite\App\Models\VersionPlanComptable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class VersionPlanComptableService implements IVersionPlanComptableService
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 'pays'];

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
        return $versionPlanComptable->orderBy('id', 'desc')->get();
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
        
        // Extraire les pays_ids si présents
        $paysIds = $data['pays_ids'] ?? [];
        unset($data['pays_ids']);
        
        $versionPlanComptable = VersionPlanComptable::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
        
        // Associer les pays
        if (!empty($paysIds)) {
            $versionPlanComptable->pays()->sync($paysIds);
        }
        
        return $versionPlanComptable->fresh($this->relations);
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
        
        // Extraire les pays_ids si présents
        $paysIds = $data['pays_ids'] ?? null;
        unset($data['pays_ids']);
        
        $versionPlanComptable = VersionPlanComptable::findOrFail($id);
        $versionPlanComptable->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        
        // Mettre à jour les pays si fournis
        if ($paysIds !== null) {
            $versionPlanComptable->pays()->sync($paysIds);
        }
        
        return $versionPlanComptable->fresh($this->relations);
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
                ->orderBy('id', 'desc')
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
                ->orderBy('id', 'desc')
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
                ->orderBy('id', 'desc')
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

            return $query->orderBy('id', 'desc')->get();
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

