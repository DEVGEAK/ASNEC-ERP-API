<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\CategorieSymptomeInterface;
use Asnec\Referentiels\App\Models\CategorieSymptome;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategorieSymptomeService implements CategorieSymptomeInterface
{
    public function getAllCategorieSymptomes(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting categorie symptome', ['id' => $id]);

            $query = CategorieSymptome::query();
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createCategorieSymptome(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating categorie symptome', ['data' => $data]);

            $categorieSymptome = CategorieSymptome::create([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'status' => $data['status'] ?? true,
            ]);

            DB::commit();
            return $categorieSymptome->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateCategorieSymptome(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating categorie symptome', [
                'id' => $id,
                'data' => $data
            ]);

            $categorieSymptome = CategorieSymptome::findOrFail($id);

            $categorieSymptome->update([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'status' => $data['status'] ?? $categorieSymptome->status,
            ]);

            DB::commit();
            return $categorieSymptome->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteCategorieSymptome(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting categorie symptome', ['id' => $id]);

            $categorieSymptome = CategorieSymptome::findOrFail($id);
            $result = $categorieSymptome->delete();

            Log::channel('asnec-health')->info('Categorie symptome deleted', [
                'id' => $id,
                'result' => $result
            ]);

            return $result;
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
