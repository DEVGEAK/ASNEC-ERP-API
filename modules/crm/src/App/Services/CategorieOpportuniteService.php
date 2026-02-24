<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Models\CategorieOpportunite;
use Asnec\Facades\ASNEC;
use Exception;

class CategorieOpportuniteService
{
    use AuthUserTrait;

    public function getAllCategorieOpportunites()
    {
        return CategorieOpportunite::with(['created_by', 'updated_by', 'deleted_by'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function getCategorieOpportunite(int $id)
    {
        return CategorieOpportunite::with(['created_by', 'updated_by', 'deleted_by'])->findOrFail($id);
    }

    public function createCategorieOpportunite(array $data)
    {
        // Retirer le code des données si présent (il sera généré automatiquement)
        unset($data['code']);
        
        $categorieData = array_merge($data, [
            'code' => ASNEC::generateUniqueCode(
                model: new CategorieOpportunite(),
                column: 'code',
                prefix: 'CAT-OPP',
                length: 10
            ),
            'created_by' => $this->getAuthenticatedUserId(),
        ]);

        return CategorieOpportunite::create($categorieData);
    }

    public function updateCategorieOpportunite(array $data, int $id)
    {
        $categorie = CategorieOpportunite::findOrFail($id);
        
        $updateData = array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]);

        $categorie->update($updateData);

        return $categorie->fresh(['created_by', 'updated_by', 'deleted_by']);
    }

    public function deleteCategorieOpportunite(int $id)
    {
        $categorie = CategorieOpportunite::findOrFail($id);
        $categorie->update(['deleted_by' => $this->getAuthenticatedUserId()]);
        $categorie->delete();

        return $categorie;
    }
}

