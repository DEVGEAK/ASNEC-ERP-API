<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\IVilleService;
use Asnec\Comptabilite\App\Models\Ville;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class VilleService implements IVilleService
{
    use AuthUserTrait;

    public function getAllVilles()
    {
        return Ville::with(['created_by', 'updated_by', 'delete_by', 'pays'])
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getVille(int $id)
    {
        return Ville::with(['created_by', 'updated_by', 'delete_by', 'pays'])->findOrFail($id);
    }

    public function createVille(array $data)
    {
        $villeData = array_merge($data, [
            'code_ville_sys' => ASNEC::generateUniqueCode(
                model: new Ville(),
                column: 'code_ville_sys',
                prefix: 'VIL',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return Ville::create($villeData);
    }

    public function updateVille(array $data, int $id)
    {
        $ville = Ville::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $ville->update($updateData);

        return $ville->fresh(['created_by', 'updated_by', 'delete_by', 'pays']);
    }

    public function deleteVille(int $id)
    {
        $ville = Ville::findOrFail($id);
        $ville->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $ville->delete();

        return $ville;
    }

    public function getVillesByPays(int $paysId)
    {
        return Ville::with(['created_by', 'updated_by', 'delete_by', 'pays'])
            ->where('pays_id', $paysId)
            ->orderBy('id', 'desc')
            ->get();
    }
}

