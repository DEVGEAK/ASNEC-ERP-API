<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\PathologieInterface;
use Asnec\Referentiels\App\Models\Pathologie;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PathologieService implements PathologieInterface
{
    use AuthUserTrait;

    public array $relations = ['departments', 'categoriePathologie'];

    public function getAllPathologies(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting pathologie', ['id' => $id]);

            if ($id) {
                // Vérifier si la pathologie existe
                $exists = Pathologie::where('id', $id)->exists();
                if (!$exists) {
                    Log::channel('asnec-health')->error('Pathologie not found', ['id' => $id]);
                    throw new \Exception("La pathologie avec l'ID {$id} n'existe pas.");
                }

                return Pathologie::with($this->relations)->findOrFail($id);
            }

            return Pathologie::with($this->relations)->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createPathologie(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating pathologie', ['data' => $data]);

            // Créer la pathologie
            $pathologie = Pathologie::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'slug' => Str::slug($data['name']),
                'status' => $data['status'] ?? true,
                'gravite' => $data['gravite'] ?? false,
                'categorie_pathologie_id' => $data['categorie_pathologie_id'] ?? null,
                'seuil_alerte_epidemique' => $data['seuil_alerte_epidemique'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ]);

            // Attacher les départements si présents
            if (isset($data['departments']) && is_array($data['departments'])) {
                $pathologie->departments()->attach($data['departments'], [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            DB::commit();
            return $pathologie;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updatePathologie(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating pathologie', [
                'id' => $id,
                'data' => $data
            ]);

            // Vérifier si la pathologie existe
            $pathologie = Pathologie::find($id);
            if (!$pathologie) {
                Log::channel('asnec-health')->error('Pathologie not found for update', ['id' => $id]);
                throw new \Exception("La pathologie avec l'ID {$id} n'existe pas.");
            }

            // Vérifier si le nom existe déjà pour une autre pathologie
            $existingPathologie = Pathologie::where('name', $data['name'])
                ->where('id', '!=', $id)
                ->first();
            if ($existingPathologie) {
                Log::channel('asnec-health')->error('Pathologie name already exists', [
                    'name' => $data['name'],
                    'existing_id' => $existingPathologie->id
                ]);
                throw new \Exception("Une pathologie avec le nom '{$data['name']}' existe déjà.");
            }

            // Vérifier les départements si présents
            if (isset($data['departments']) && !empty($data['departments'])) {
                $existingDepartments = \Asnec\Referentiels\App\Models\Department::whereIn('id', $data['departments'])->pluck('id')->toArray();
                $nonExistingDepartments = array_diff($data['departments'], $existingDepartments);

                if (!empty($nonExistingDepartments)) {
                    Log::channel('asnec-health')->error('Invalid departments provided', [
                        'invalid_departments' => $nonExistingDepartments
                    ]);
                    throw new \Exception("Les départements suivants n'existent pas : " . implode(', ', $nonExistingDepartments));
                }
            }

            // Mettre à jour la pathologie
            $pathologie->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? $pathologie->description,
                'slug' => Str::slug($data['name']),
                'status' => $data['status'] ?? $pathologie->status,
                'gravite' => $data['gravite'] ?? $pathologie->gravite,
                'categorie_pathologie_id' => $data['categorie_pathologie_id'] ?? $pathologie->categorie_pathologie_id,
                'seuil_alerte_epidemique' => $data['seuil_alerte_epidemique'] ?? $pathologie->seuil_alerte_epidemique,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            // Mettre à jour les départements si présents
            if (isset($data['departments'])) {
                $pathologie->departments()->sync($data['departments'], [
                    'is_active' => true,
                    'updated_at' => now()
                ]);
            }

            DB::commit();

            Log::channel('asnec-health')->info('Pathologie updated successfully', [
                'id' => $id,
                'name' => $pathologie->name
            ]);

            return $pathologie->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deletePathologie(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Attempting to delete pathologie', ['id' => $id]);

            // Vérifier si la pathologie existe
            $pathologie = Pathologie::find($id);
            if (!$pathologie) {
                Log::channel('asnec-health')->error('Pathologie not found for deletion', ['id' => $id]);
                throw new \Exception("La pathologie avec l'ID {$id} n'existe pas.");
            }

            // Vérifier si la pathologie a des relations
            if ($pathologie->departments()->count() > 0) {
                Log::channel('asnec-health')->warning('Pathologie has related departments', [
                    'id' => $id,
                    'department_count' => $pathologie->departments()->count()
                ]);
                // Détacher d'abord les départements
                $pathologie->departments()->detach();
            }

            $result = $pathologie->delete();

            Log::channel('asnec-health')->info('Pathologie deleted successfully', [
                'id' => $id,
                'result' => $result
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return mixed
     */
    public function getPathologieServices()
    {
        try {
            Log::channel('asnec-health')->info('Getting pathologies for service', [
                'department_id' => $this->getDepartmentId()
            ]);

            return Pathologie::with($this->relations)
                ->whereHas('departments', function($query) {
                    $query->where('departments.id', $this->getDepartmentId())
                         ->where('pathologie_department.is_active', true);
                })
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
