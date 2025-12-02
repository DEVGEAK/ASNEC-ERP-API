<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\IPaysService;
use Asnec\Comptabilite\App\Models\Pays;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class PaysService implements IPaysService
{
    use AuthUserTrait;

    public function getAllPays()
    {
        return Pays::with(['created_by', 'updated_by', 'delete_by', 'villes'])
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getPays(int $id)
    {
        return Pays::with(['created_by', 'updated_by', 'delete_by', 'villes'])->findOrFail($id);
    }

    public function createPays(array $data)
    {
        $paysData = array_merge($data, [
            'code_pays_sys' => ASNEC::generateUniqueCode(
                model: new Pays(),
                column: 'code_pays_sys',
                prefix: 'PAY',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return Pays::create($paysData);
    }

    public function updatePays(array $data, int $id)
    {
        $pays = Pays::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $pays->update($updateData);

        return $pays->fresh(['created_by', 'updated_by', 'delete_by', 'villes']);
    }

    public function deletePays(int $id)
    {
        $pays = Pays::findOrFail($id);
        $pays->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $pays->delete();

        return $pays;
    }
}

