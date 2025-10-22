<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\TypeRelanceTiersInterface;
use Asnec\Referentiels\App\Models\TypeRelanceTiers;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class TypeRelanceTiersService implements TypeRelanceTiersInterface
{
    use AuthUserTrait;

    public function getAllTypeRelanceTiers()
    {
        return TypeRelanceTiers::with(['created_by', 'updated_by', 'delete_by'])->get();
    }

    public function getTypeRelanceTiers(int $id)
    {
        return TypeRelanceTiers::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createTypeRelanceTiers(array $data)
    {
        $typeRelanceTiersData = array_merge($data, [
            'code_type_relance_tiers_sys' => ASNEC::generateUniqueCode(
                model: new TypeRelanceTiers(),
                column: 'code_type_relance_tiers_sys',
                prefix: 'TRT',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return TypeRelanceTiers::create($typeRelanceTiersData);
    }

    public function updateTypeRelanceTiers(array $data, int $id)
    {
        $typeRelanceTiers = TypeRelanceTiers::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $typeRelanceTiers->update($updateData);

        return $typeRelanceTiers->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteTypeRelanceTiers(int $id)
    {
        $typeRelanceTiers = TypeRelanceTiers::findOrFail($id);
        $typeRelanceTiers->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $typeRelanceTiers->delete();

        return $typeRelanceTiers;
    }
}

