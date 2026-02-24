<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\TypeActiviteTiersInterface;
use Asnec\Crm\App\Models\TypeActiviteTiers;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class TypeActiviteTiersService implements TypeActiviteTiersInterface
{
    use AuthUserTrait;

    public function getAllTypeActiviteTiers()
    {
        return TypeActiviteTiers::with(['created_by', 'updated_by', 'delete_by'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function getTypeActiviteTiers(int $id)
    {
        return TypeActiviteTiers::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createTypeActiviteTiers(array $data)
    {
        $typeActiviteTiersData = array_merge($data, [
            'code_type_activite_tiers_sys' => ASNEC::generateUniqueCode(
                model: new TypeActiviteTiers(),
                column: 'code_type_activite_tiers_sys',
                prefix: 'TAT',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return TypeActiviteTiers::create($typeActiviteTiersData);
    }

    public function updateTypeActiviteTiers(array $data, int $id)
    {
        $typeActiviteTiers = TypeActiviteTiers::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $typeActiviteTiers->update($updateData);

        return $typeActiviteTiers->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteTypeActiviteTiers(int $id)
    {
        $typeActiviteTiers = TypeActiviteTiers::findOrFail($id);
        $typeActiviteTiers->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $typeActiviteTiers->delete();

        return $typeActiviteTiers;
    }
}


