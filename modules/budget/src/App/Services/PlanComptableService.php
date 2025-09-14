<?php

namespace Asnec\Budget\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budget\App\Interfaces\PlanComptableInterface;
use Asnec\Budget\App\Models\PlanComptable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class PlanComptableService implements PlanComptableInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 
    'versionPlanComptable', 'categorie', 
    'children.children.children'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllPlanComptable(int $id = null): mixed
    {
        $planComptable = PlanComptable::with($this->relations);
        if ($id) {
            return $planComptable->findOrFail($id);
        }
        return $planComptable->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createPlanComptable(array $data): mixed
    {
        return PlanComptable::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updatePlanComptable(array $data, int $id): mixed
    {
        $planComptable = PlanComptable::findOrFail($id);
        $planComptable->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $planComptable;
    }

    /**
     * @param int $niveau
     * @return Collection
     */
    public function getPlanComptableByNiveau(int $niveau): Collection
    {
        try {
            return PlanComptable::with($this->relations)
                ->byNiveau($niveau)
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
    public function getPlanComptableByCode(string $code): Collection
    {
        try {
            return PlanComptable::with($this->relations)
                ->byCode($code)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $codePlanComptable
     * @return Collection
     */
    public function getPlanComptableByCodePlanComptable(string $codePlanComptable): Collection
    {
        try {
            return PlanComptable::with($this->relations)
                ->byCodePlanComptable($codePlanComptable)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param string $codePlanComptableSys
     * @return Collection
     */
    public function getPlanComptableByCodePlanComptableSys(string $codePlanComptableSys): Collection
    {
        try {
            return PlanComptable::with($this->relations)
                ->byCodePlanComptableSys($codePlanComptableSys)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getParents(): Collection
    {
        try {
            return PlanComptable::with($this->relations)
                ->parents()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getChildren(): Collection
    {
        try {
            return PlanComptable::with($this->relations)
                ->children()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les plans comptables selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterPlanComptable(array $filters = []): Collection
    {
        try {
            $query = PlanComptable::with($this->relations);

            // Filtrer par niveau
            if (isset($filters['niveau']) && $filters['niveau'] !== null) {
                $query->where('niveau', (int)$filters['niveau']);
            }

            // Filtrer par code
            if (isset($filters['code']) && !empty($filters['code'])) {
                $query->byCode($filters['code']);
            }

            // Filtrer par code plan comptable
            if (isset($filters['code_plan_comptable']) && !empty($filters['code_plan_comptable'])) {
                $query->byCodePlanComptable($filters['code_plan_comptable']);
            }

            // Filtrer par code plan comptable système
            if (isset($filters['code_plan_comptable_sys']) && !empty($filters['code_plan_comptable_sys'])) {
                $query->byCodePlanComptableSys($filters['code_plan_comptable_sys']);
            }

            // Filtrer par parent_id
            if (isset($filters['parent_id'])) {
                if ($filters['parent_id'] === null) {
                    $query->parents();
                } else {
                    $query->where('parent_id', $filters['parent_id']);
                }
            }

            // Filtrer par type
            if (isset($filters['type']) && !empty($filters['type'])) {
                $query->byType($filters['type']);
            }

            // Filtrer par nature
            if (isset($filters['nature']) && !empty($filters['nature'])) {
                $query->byNature($filters['nature']);
            }

            // Filtrer par catégorie plan comptable
            if (isset($filters['categorie_plan_comptable_id']) && $filters['categorie_plan_comptable_id'] !== null) {
                $query->byCategoriePlanComptable($filters['categorie_plan_comptable_id']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('libelle', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
                      ->orWhere('code_plan_comptable', 'LIKE', "%{$search}%")
                      ->orWhere('code_plan_comptable_sys', 'LIKE', "%{$search}%")
                      ->orWhere('type', 'LIKE', "%{$search}%")
                      ->orWhere('nature', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
