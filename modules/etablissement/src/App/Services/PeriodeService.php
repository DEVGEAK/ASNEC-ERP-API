<?php

namespace Asnec\Etablissement\App\Services;

use Asnec\Etablissement\App\Interfaces\PeriodeInterface;
use Asnec\Etablissement\App\Models\Periode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PeriodeService implements PeriodeInterface
{
    public $relations = ['anneeScolaire'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllPeriodes(int $id = null): mixed
    {
        $periode = Periode::with($this->relations);
        
        if ($id) {
            return $periode->findOrFail($id);
        }
        
        return $periode->orderBy('libelle')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createPeriode(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $periode = Periode::create([
                    'annee_scolaire_id' => $data['annee_scolaire_id'],
                    'libelle' => $data['libelle'],
                    'description' => $data['description'] ?? null,
                    'status' => $data['status'] ?? true,
                ]);
                
                return $periode->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updatePeriode(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $periode = Periode::findOrFail($id);
                
                $periode->update([
                    'annee_scolaire_id' => $data['annee_scolaire_id'] ?? $periode->annee_scolaire_id,
                    'libelle' => $data['libelle'] ?? $periode->libelle,
                    'description' => $data['description'] ?? $periode->description,
                    'status' => $data['status'] ?? $periode->status,
                ]);
                
                return $periode->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return bool
     */
    public function deletePeriode(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $periode = Periode::findOrFail($id);
                return $periode->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}

