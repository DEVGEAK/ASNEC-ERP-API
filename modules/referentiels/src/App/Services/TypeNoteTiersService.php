<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\TypeNoteTiersInterface;
use Asnec\Referentiels\App\Models\TypeNoteTiers;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class TypeNoteTiersService implements TypeNoteTiersInterface
{
    use AuthUserTrait;

    public function getAllTypeNoteTiers()
    {
        return TypeNoteTiers::with(['created_by', 'updated_by', 'delete_by'])->get();
    }

    public function getTypeNoteTiers(int $id)
    {
        return TypeNoteTiers::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createTypeNoteTiers(array $data)
    {
        $typeNoteTiersData = array_merge($data, [
            'code_type_note_tiers_sys' => ASNEC::generateUniqueCode(
                model: new TypeNoteTiers(),
                column: 'code_type_note_tiers_sys',
                prefix: 'TNT',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return TypeNoteTiers::create($typeNoteTiersData);
    }

    public function updateTypeNoteTiers(array $data, int $id)
    {
        $typeNoteTiers = TypeNoteTiers::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $typeNoteTiers->update($updateData);

        return $typeNoteTiers->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteTypeNoteTiers(int $id)
    {
        $typeNoteTiers = TypeNoteTiers::findOrFail($id);
        $typeNoteTiers->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $typeNoteTiers->delete();

        return $typeNoteTiers;
    }
}

