<?php

namespace Asnec\Etablissement\App\Services;

use Asnec\Etablissement\App\Interfaces\MatiereInterface;
use Asnec\Etablissement\App\Models\Matiere;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MatiereService implements MatiereInterface
{
    public $relations = ['niveauxMatieres.niveau.cycle'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllMatieres(int $id = null): mixed
    {
        $matiere = Matiere::with($this->relations);
        
        if ($id) {
            return $matiere->findOrFail($id);
        }
        
        return $matiere->orderBy('libelle')->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createMatiere(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                $matiere = Matiere::create([
                    'libelle' => $data['libelle'],
                    'description' => $data['description'] ?? null,
                    'status' => $data['status'] ?? true,
                ]);
                
                return $matiere->load($this->relations);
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
    public function updateMatiere(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $matiere = Matiere::findOrFail($id);
                
                $matiere->update([
                    'libelle' => $data['libelle'] ?? $matiere->libelle,
                    'description' => $data['description'] ?? $matiere->description,
                    'status' => $data['status'] ?? $matiere->status,
                ]);
                
                return $matiere->load($this->relations);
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
    public function deleteMatiere(int $id): bool
    {
        try {
            return DB::transaction(function () use ($id) {
                $matiere = Matiere::findOrFail($id);
                return $matiere->delete();
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage() . " " . $e->getTraceAsString() . " " . $e->getFile() . " " . $e->getLine());
            throw $e;
        }
    }
}

