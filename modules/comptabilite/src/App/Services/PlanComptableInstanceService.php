<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\IPlanComptableInstanceService;
use Asnec\Comptabilite\App\Models\PlanComptableInstance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class PlanComptableInstanceService implements IPlanComptableInstanceService
{
    use AuthUserTrait;

    public $relations = ['createdBy', 'updatedBy',
    'modelePlanComptable', 'categorie', 'versionPlanComptable',
    'children.children.children'];

    /**
     * Nettoyer les données en convertissant les chaînes vides en null
     * @param array $data
     * @return array
     */
    private function cleanData(array $data): array
    {
        $nullableFields = [
            'code_plan_comptable',
            'type',
            'nature',
            'modele_plan_comptable_id',
            'parent_id',
            'categorie_plan_comptable_id',
            'version_plan_comptable_id'
        ];

        foreach ($nullableFields as $field) {
            if (isset($data[$field]) && ($data[$field] === '' || $data[$field] === 'null')) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllPlanComptableInstance(int $id = null): mixed
    {
        $planComptable = PlanComptableInstance::with($this->relations);
        if ($id) {
            $result = $planComptable->find($id);
            if (!$result) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException("Plan comptable avec l'ID {$id} non trouvé");
            }
            return $result;
        }
        return $planComptable->orderBy('id', 'desc')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createPlanComptableInstance(array $data): mixed
    {
        // Nettoyer les données: convertir les chaînes vides en null
        $cleanedData = $this->cleanData($data);

        return PlanComptableInstance::create(array_merge($cleanedData, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]))->load($this->relations);
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updatePlanComptableInstance(array $data, int $id): mixed
    {
        // Nettoyer les données: convertir les chaînes vides en null
        $cleanedData = $this->cleanData($data);

        $planComptable = PlanComptableInstance::findOrFail($id);
        $planComptable->update(array_merge($cleanedData, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $planComptable->fresh($this->relations);
    }

    /**
     * @param int $niveau
     * @return Collection
     */
    public function getPlanComptableInstanceByNiveau(int $niveau): Collection
    {
        try {
            return PlanComptableInstance::with($this->relations)
                ->byNiveau($niveau)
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
    public function getPlanComptableInstanceByCode(string $code): Collection
    {
        try {
            return PlanComptableInstance::with($this->relations)
                ->byCode($code)
                ->orderBy('id', 'desc')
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
    public function getPlanComptableInstanceByCodePlanComptable(string $codePlanComptable): Collection
    {
        try {
            return PlanComptableInstance::with($this->relations)
                ->byCodePlanComptable($codePlanComptable)
                ->orderBy('id', 'desc')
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
    public function getPlanComptableInstanceByCodePlanComptableSys(string $codePlanComptableSys): Collection
    {
        try {
            return PlanComptableInstance::with($this->relations)
                ->byCodePlanComptableSys($codePlanComptableSys)
                ->orderBy('id', 'desc')
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $modeleId
     * @return Collection
     */
    public function getPlanComptableInstanceByModele(int $modeleId): Collection
    {
        try {
            return PlanComptableInstance::with($this->relations)
                ->byModelePlanComptable($modeleId)
                ->orderBy('id', 'desc')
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
            return PlanComptableInstance::with($this->relations)
                ->parents()
                ->orderBy('id', 'desc')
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
            return PlanComptableInstance::with($this->relations)
                ->children()
                ->orderBy('id', 'desc')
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
    public function filterPlanComptableInstance(array $filters = []): Collection
    {
        try {
            $query = PlanComptableInstance::with($this->relations);

            // Filtrer par modèle plan comptable
            if (isset($filters['modele_plan_comptable_id']) && $filters['modele_plan_comptable_id'] !== null) {
                $query->byModelePlanComptable($filters['modele_plan_comptable_id']);
            }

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

            // Filtrer par version plan comptable
            if (isset($filters['version_plan_comptable_id']) && $filters['version_plan_comptable_id'] !== null) {
                $query->where('version_plan_comptable_id', $filters['version_plan_comptable_id']);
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

            return $query->orderBy('id', 'desc')->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}

