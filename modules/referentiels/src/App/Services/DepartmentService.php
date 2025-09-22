<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\DepartmentInterface;
use Asnec\Referentiels\App\Models\Department;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DepartmentService implements DepartmentInterface
{
    use AuthUserTrait;

    public $relations = ['agents.personne','created_by',
    'updated_by', 'parent', 'enfants', 'tiers'];
    public $relations2 = ['agents.personne','enfants', 'tiers'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllDepartments(int $id = null): mixed
    {
        $department = Department::with($this->relations)
                            ->orderBy('created_at', 'desc');
        
        if ($id) {
            return $department->findOrFail($id);
        }
        
        return $department->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createDepartment(array $data): mixed
    {
        if (!isset($data['code_department_sys']) || empty($data['code_department_sys'])) {
            if (class_exists('Asnec\\Facades\\ASNEC')) {
                $data['code_department_sys'] = \Asnec\Facades\ASNEC::generateUniqueCode(
                    model: new Department(),
                    column: 'code_department_sys',
                    prefix: 'DEP',
                    length: 10
                );
            } else {
                $data['code_department_sys'] = uniqid('DEP');
            }
        }
        return Department::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
            'status_system' => 1,
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateDepartment(array $data, int $id): mixed
    {
        $department = Department::findOrFail($id);
        $department->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]));
        return $department;
    }

    /**
     * @return Collection
     */
    public function getAllAssureurs(): Collection
    {
        try {
            $assureurs = Department::with($this->relations)
                ->where('type', 'ASSUREUR')
                ->get();
            return $assureurs;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getAllPartenairesPrescripteurs(): Collection
    {
        try {
            $partenairesPrescripteurs = Department::with($this->relations)
                ->where('type', 'PARTENAIRE_PRESCRIPTEUR')
                ->get();
            return $partenairesPrescripteurs;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
    {
        try {
            $services = Department::with($this->relations)
                ->where('type', 'SERVICE')
                ->get();
            return $services;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getAllFournisseurs(): Collection
    {
        try {
            // Note: 'FOURNISSEUR' n'existe pas dans l'enum, retourner une collection vide
            // ou utiliser une valeur enum existante selon les besoins métier
            $fournisseurs = Department::with($this->relations)
                ->where('type', 'ENTREPOT') // ou une autre valeur selon les besoins
                ->get();
            return $fournisseurs;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getDepartmentModuleAcceuil() {
        try {
            $data = Department::with($this->relations)
                ->where('type', 'SERVICE')
                ->where('status', true)
                ->where('visible_acceuil', true)
                ->get();
            return $data;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Get departments by an array of step IDs
     * @param array $stepIds
     * @return Collection
     */
    public function getDepartmentsBySteps(array $stepIds): Collection
    {
        try {
            return Department::with($this->relations2)
                ->whereHas('step_module_departments', function($query) use ($stepIds) {
                    $query->whereIn('step_module_id', $stepIds);
                })
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function getDepartmentsByType(string $type): Collection
    {
        try {
            return Department::with($this->relations)
                ->where('type', $type)
                ->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Filtrer les départements selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterDepartments(array $filters = []): Collection
    {
        try {
            $query = Department::with($this->relations);

            // Filtrer par service_urgence
            if (isset($filters['service_urgence']) && $filters['service_urgence'] !== null) {
                $query->where('service_urgence', (bool)$filters['service_urgence']);
            }

            // Filtrer par visible_acceuil
            if (isset($filters['visible_acceuil']) && $filters['visible_acceuil'] !== null) {
                $query->where('visible_acceuil', (bool)$filters['visible_acceuil']);
            }

            // Filtrer par status
            if (isset($filters['status']) && $filters['status'] !== null) {
                $query->where('status', (bool)$filters['status']);
            }

            // Filtrer par types de département (slug du type)
            if (isset($filters['type_slugs']) && is_array($filters['type_slugs']) && !empty($filters['type_slugs'])) {
                // Mapping des slugs vers les valeurs enum
                $typeMapping = [
                    'assureur' => 'ASSUREUR',
                    'service' => 'SERVICE',
                    'unite' => 'UNITE',
                    'direction' => 'DIRECTION',
                    'banque' => 'BANQUE',
                    'entrepot' => 'ENTREPOT',
                    'partenaire_prescripteur' => 'PARTENAIRE_PRESCRIPTEUR',
                    'chantier' => 'CHANTIER',
                ];

                $enumTypes = [];
                foreach ($filters['type_slugs'] as $slug) {
                    if (isset($typeMapping[$slug])) {
                        $enumTypes[] = $typeMapping[$slug];
                    }
                }

                if (!empty($enumTypes)) {
                    $query->whereIn('type', $enumTypes);
                }
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Toggle status_system d'un département (active/désactive)
     * @param int $id
     * @return mixed
     */
    public function toggleStatusSystem(int $id): mixed
    {
        try {
            $department = Department::findOrFail($id);
            
            // Toggle : si status_system = 1, on met 0, sinon on met 1
            $department->status_system = $department->status_system === 1 ? 0 : 1;
            //$department->updated_by = $this->getAuthUser()?->id;
            $department->save();
            
            return $department->load($this->relations);
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
