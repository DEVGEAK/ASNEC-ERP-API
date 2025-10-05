<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\VersionProtocoleInterface;
use Asnec\Referentiels\App\Models\VersionProtocole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VersionProtocoleService implements VersionProtocoleInterface
{
    public function getAllVersionsProtocole(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting version protocole', ['id' => $id]);

            $query = VersionProtocole::query();
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createVersionProtocole(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating version protocole', ['data' => $data]);

            $versionProtocole = VersionProtocole::create([
                'nom' => $data['nom'],
                'code' => $data['code'],
                'actif' => $data['actif'] ?? true,
            ]);

            DB::commit();
            return $versionProtocole->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateVersionProtocole(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating version protocole', [
                'id' => $id,
                'data' => $data
            ]);

            $versionProtocole = VersionProtocole::findOrFail($id);

            $versionProtocole->update([
                'nom' => $data['nom'],
                'code' => $data['code'],
                'actif' => $data['actif'] ?? $versionProtocole->actif,
            ]);

            DB::commit();
            return $versionProtocole->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteVersionProtocole(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting version protocole', ['id' => $id]);

            $versionProtocole = VersionProtocole::findOrFail($id);
            $result = $versionProtocole->delete();

            Log::channel('asnec-health')->info('Version protocole deleted', [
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
