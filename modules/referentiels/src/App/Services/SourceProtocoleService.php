<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\SourceProtocoleInterface;
use Asnec\Referentiels\App\Models\SourceProtocole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SourceProtocoleService implements SourceProtocoleInterface
{
    public function getAllSourcesProtocole(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting source protocole', ['id' => $id]);

            $query = SourceProtocole::query();
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createSourceProtocole(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating source protocole', ['data' => $data]);

            $sourceProtocole = SourceProtocole::create([
                'nom' => $data['nom'],
                'code' => $data['code'],
                'description' => $data['description'] ?? null,
                'actif' => $data['actif'] ?? true,
            ]);

            DB::commit();
            return $sourceProtocole->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateSourceProtocole(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating source protocole', [
                'id' => $id,
                'data' => $data
            ]);

            $sourceProtocole = SourceProtocole::findOrFail($id);

            $sourceProtocole->update([
                'nom' => $data['nom'],
                'code' => $data['code'],
                'description' => $data['description'] ?? $sourceProtocole->description,
                'actif' => $data['actif'] ?? $sourceProtocole->actif,
            ]);

            DB::commit();
            return $sourceProtocole->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteSourceProtocole(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting source protocole', ['id' => $id]);

            $sourceProtocole = SourceProtocole::findOrFail($id);
            $result = $sourceProtocole->delete();

            Log::channel('asnec-health')->info('Source protocole deleted', [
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
