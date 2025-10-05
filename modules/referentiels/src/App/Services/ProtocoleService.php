<?php

namespace Asnec\Referentiels\App\Services;

use Asnec\Referentiels\App\Interfaces\ProtocoleInterface;
use Asnec\Referentiels\App\Models\Protocole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProtocoleService implements ProtocoleInterface
{
    public array $relations = ['sourceProtocole', 'pathologie', 'versionProtocole', 'prescriptions.prestation', 'medicamentsAlternatifs'];

    public function getAllProtocoles(int $id = null)
    {
        try {
            Log::channel('asnec-health')->info('Getting protocole', ['id' => $id]);

            $query = Protocole::with($this->relations);
            if ($id) {
                return $query->findOrFail($id);
            }
            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function createProtocole(array $data)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Creating protocole', ['data' => $data]);

            $protocole = Protocole::create([
                'nom' => $data['nom'],
                'source_id' => $data['source_id'],
                'pathologie_id' => $data['pathologie_id'],
                'version_protocole_id' => $data['version_protocole_id'],
                'actif' => $data['actif'] ?? true,
            ]);

            // Créer les prescriptions
            if (isset($data['prescriptions']) && is_array($data['prescriptions'])) {
                foreach ($data['prescriptions'] as $prescription) {
                    $protocole->prescriptions()->create([
                        'prestation_id' => $prescription['prestation_id'],
                        'posologie' => $prescription['posologie'],
                        'duree_jours' => $prescription['duree_jours'] ?? null,
                        'voie_administration' => $prescription['voie_administration'] ?? 'ORALE',
                        'condition_prescription' => $prescription['condition_prescription'] ?? null,
                    ]);
                }
            }

            // Attacher les médicaments alternatifs
            if (isset($data['medicaments_alternatifs']) && is_array($data['medicaments_alternatifs'])) {
                $protocole->medicamentsAlternatifs()->attach($data['medicaments_alternatifs']);
            }

            DB::commit();
            return $protocole->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function updateProtocole(array $data, int $id)
    {
        DB::beginTransaction();
        try {
            Log::channel('asnec-health')->info('Updating protocole', [
                'id' => $id,
                'data' => $data
            ]);

            $protocole = Protocole::findOrFail($id);

            $protocole->update([
                'nom' => $data['nom'],
                'source_id' => $data['source_id'],
                'pathologie_id' => $data['pathologie_id'],
                'version_protocole_id' => $data['version_protocole_id'],
                'actif' => $data['actif'] ?? $protocole->actif,
            ]);

            // Supprimer les anciennes prescriptions et créer les nouvelles
            if (isset($data['prescriptions'])) {
                $protocole->prescriptions()->delete();
                foreach ($data['prescriptions'] as $prescription) {
                    $protocole->prescriptions()->create([
                        'prestation_id' => $prescription['prestation_id'],
                        'posologie' => $prescription['posologie'],
                        'duree_jours' => $prescription['duree_jours'] ?? null,
                        'voie_administration' => $prescription['voie_administration'] ?? 'ORALE',
                        'condition_prescription' => $prescription['condition_prescription'] ?? null,
                    ]);
                }
            }

            // Synchroniser les médicaments alternatifs
            if (isset($data['medicaments_alternatifs'])) {
                $protocole->medicamentsAlternatifs()->sync($data['medicaments_alternatifs']);
            }

            DB::commit();
            return $protocole->fresh($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    public function deleteProtocole(int $id): bool
    {
        try {
            Log::channel('asnec-health')->info('Deleting protocole', ['id' => $id]);

            $protocole = Protocole::findOrFail($id);
            $result = $protocole->delete();

            Log::channel('asnec-health')->info('Protocole deleted', [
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
