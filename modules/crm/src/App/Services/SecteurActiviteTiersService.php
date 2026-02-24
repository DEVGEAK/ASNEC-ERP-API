<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\SecteurActiviteTiersInterface;
use Asnec\Crm\App\Models\SecteurActiviteTiers;
use Asnec\Facades\ASNEC;
use Illuminate\Support\Str;

class SecteurActiviteTiersService implements SecteurActiviteTiersInterface
{
    use AuthUserTrait;

    public function getAllSecteurActiviteTiers()
    {
        return SecteurActiviteTiers::with(['created_by', 'updated_by', 'delete_by'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function getSecteurActiviteTiers(int $id)
    {
        return SecteurActiviteTiers::with(['created_by', 'updated_by', 'delete_by'])->findOrFail($id);
    }

    public function createSecteurActiviteTiers(array $data)
    {
        $secteurActiviteTiersData = array_merge($data, [
            'code_secteur_activite_tiers_sys' => ASNEC::generateUniqueCode(
                model: new SecteurActiviteTiers(),
                column: 'code_secteur_activite_tiers_sys',
                prefix: 'SAT',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        return SecteurActiviteTiers::create($secteurActiviteTiersData);
    }

    public function updateSecteurActiviteTiers(array $data, int $id)
    {
        $secteurActiviteTiers = SecteurActiviteTiers::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            'slug' => Str::slug($data['name']),
        ]);

        $secteurActiviteTiers->update($updateData);

        return $secteurActiviteTiers->fresh(['created_by', 'updated_by', 'delete_by']);
    }

    public function deleteSecteurActiviteTiers(int $id)
    {
        $secteurActiviteTiers = SecteurActiviteTiers::findOrFail($id);
        $secteurActiviteTiers->update(['delete_by' => $this->getAuthenticatedUserId()]);
        $secteurActiviteTiers->delete();

        return $secteurActiviteTiers;
    }
}


