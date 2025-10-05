<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\CategoriePlainteInterface;
use Asnec\Referentiels\App\Models\CategoriePlainte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CategoriePlainteService implements CategoriePlainteInterface
{
    public function getAllCategoriePlaintes(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting categorie plainte', ['id' => $id]);

            $query = CategoriePlainte::query();
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createCategoriePlainte(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating categorie plainte', ['data' => $data]);

            $categoriePlainte = CategoriePlainte::create([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'status' => $data['status'] ?? true,
            ]);

            DB::commit();
            return $categoriePlainte->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateCategoriePlainte(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating categorie plainte', [
                'id' => $id,
                'data' => $data
            ]);

            $categoriePlainte = CategoriePlainte::findOrFail($id);

            $categoriePlainte->update([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'status' => $data['status'] ?? $categoriePlainte->status,
            ]);

            DB::commit();
            return $categoriePlainte->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteCategoriePlainte(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting categorie plainte', ['id' => $id]);

            $categoriePlainte = CategoriePlainte::findOrFail($id);
            $result = $categoriePlainte->delete();

            Log::channel('asnec-health')->info('Categorie plainte deleted', [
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
