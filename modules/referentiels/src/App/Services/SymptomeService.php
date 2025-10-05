<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\SymptomeInterface;
use Asnec\Referentiels\App\Models\Symptome;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SymptomeService implements SymptomeInterface
{
    use AuthUserTrait;

    public array $relations = ['departments', 'categorieSymptome'];

    public function getAllSymptomes(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting symptome', ['id' => $id]);

            $query = Symptome::with($this->relations);
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createSymptome(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating symptome', ['data' => $data]);

            $symptome = Symptome::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'slug' => Str::slug($data['name']),
                'status' => $data['status'] ?? true,
                'categorie_symptome_id' => $data['categorie_symptome_id'] ?? null,
                'created_by' => $this->getAuthenticatedUserId()
            ]);

            if (isset($data['departments']) && is_array($data['departments'])) {
                $symptome->departments()->attach($data['departments'], [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            DB::commit();
            return $symptome->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateSymptome(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating symptome', [
                'id' => $id,
                'data' => $data
            ]);

            $symptome = Symptome::findOrFail($id);

            $symptome->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? $symptome->description,
                'slug' => Str::slug($data['name']),
                'status' => $data['status'] ?? $symptome->status,
                'categorie_symptome_id' => $data['categorie_symptome_id'] ?? $symptome->categorie_symptome_id,
                'updated_by' => $this->getAuthenticatedUserId()
            ]);

            if (isset($data['departments'])) {
                $symptome->departments()->sync($data['departments'], [
                    'is_active' => true,
                    'updated_at' => now()
                ]);
            }

            DB::commit();
            return $symptome->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteSymptome(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting symptome', ['id' => $id]);

            $symptome = Symptome::findOrFail($id);
            $result = $symptome->delete();

            Log::channel('asnec-health')->info('Symptome deleted', [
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
    public function getSymptomesServices()
    {
        try {
            Log::channel('asnec-health')->info('Getting symptomes for service', [
                'department_id' => $this->getDepartmentId()
            ]);

            return Symptome::with($this->relations)
                ->whereHas('departments', function($query) {
                    $query->where('departments.id', $this->getDepartmentId())
                         ->where('symptome_department.is_active', true);
                })
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
