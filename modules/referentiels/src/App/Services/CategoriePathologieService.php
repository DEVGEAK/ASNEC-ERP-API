<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\CategoriePathologieInterface;
use Asnec\Referentiels\App\Models\CategoriePathologie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategoriePathologieService implements CategoriePathologieInterface
{
    public function getAllCategoriePathologies(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting categorie pathologie', ['id' => $id]);

            $query = CategoriePathologie::query();
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createCategoriePathologie(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating categorie pathologie', ['data' => $data]);

            $categoriePathologie = CategoriePathologie::create([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'status' => $data['status'] ?? true,
            ]);

            DB::commit();
            return $categoriePathologie->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateCategoriePathologie(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating categorie pathologie', [
                'id' => $id,
                'data' => $data
            ]);

            $categoriePathologie = CategoriePathologie::findOrFail($id);

            $categoriePathologie->update([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'status' => $data['status'] ?? $categoriePathologie->status,
            ]);

            DB::commit();
            return $categoriePathologie->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteCategoriePathologie(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting categorie pathologie', ['id' => $id]);

            $categoriePathologie = CategoriePathologie::findOrFail($id);
            $result = $categoriePathologie->delete();

            Log::channel('asnec-health')->info('Categorie pathologie deleted', [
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
