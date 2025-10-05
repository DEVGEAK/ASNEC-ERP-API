<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\PlainteInterface;
use Asnec\Referentiels\App\Models\Plainte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PlainteService implements PlainteInterface
{
    use AuthUserTrait;

    public array $relations = ['departments', 'categoriePlainte'];

    public function getAllPlaintes(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting plainte', ['id' => $id]);

            $query = Plainte::with($this->relations);
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createPlainte(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating plainte', ['data' => $data]);

            $plainte = Plainte::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'slug' => Str::slug($data['name']),
                'status' => $data['status'] ?? true,
                'categorie_plainte_id' => $data['categorie_plainte_id'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ]);

            if (isset($data['departments']) && is_array($data['departments'])) {
                $plainte->departments()->attach($data['departments'], [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            DB::commit();
            return $plainte->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updatePlainte(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating plainte', [
                'id' => $id,
                'data' => $data
            ]);

            $plainte = Plainte::findOrFail($id);

            $plainte->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? $plainte->description,
                'slug' => Str::slug($data['name']),
                'status' => $data['status'] ?? $plainte->status,
                'categorie_plainte_id' => $data['categorie_plainte_id'] ?? $plainte->categorie_plainte_id,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            if (isset($data['departments'])) {
                $plainte->departments()->sync($data['departments'], [
                    'is_active' => true,
                    'updated_at' => now()
                ]);
            }

            DB::commit();
            return $plainte->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deletePlainte(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting plainte', ['id' => $id]);

            $plainte = Plainte::findOrFail($id);
            $result = $plainte->delete();

            Log::channel('asnec-health')->info('Plainte deleted', [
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
    public function getPlainteServices()
    {
        try {
            Log::channel('asnec-health')->info('Getting plaintes for service', [
                'department_id' => $this->getDepartmentId()
            ]);

            return Plainte::with($this->relations)
                ->whereHas('departments', function($query) {
                    $query->where('departments.id', $this->getDepartmentId())
                         ->where('plainte_department.is_active', true);
                })
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
