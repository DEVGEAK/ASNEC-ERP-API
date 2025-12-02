<?php

namespace Asnec\Comptabilite\App\Services;

use Asnec\Comptabilite\App\Interfaces\IAccountAccountTypeService;
use Asnec\Comptabilite\App\Models\AccountAccountType;
use Illuminate\Support\Facades\DB;
use App\Traits\AuthUserTrait;

class AccountAccountTypeService implements IAccountAccountTypeService
{
    use AuthUserTrait;

    /**
     * Récupère tous les types de comptes avec filtres optionnels
     */
    public function all(array $filters = []): array
    {
        $query = AccountAccountType::query();

        // Filtre par recherche (name)
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        // Filtre par type
        if (isset($filters['type']) && !empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Filtre par internal_group
        if (isset($filters['internal_group']) && !empty($filters['internal_group'])) {
            $query->where('internal_group', $filters['internal_group']);
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'name';
        $sortOrder = $filters['sort_order'] ?? 'asc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->get()->toArray();
    }

    /**
     * Récupère un type de compte par son ID
     */
    public function show(int $id): ?object
    {
        return AccountAccountType::find($id);
    }

    /**
     * Crée un nouveau type de compte
     */
    public function store(array $data): object
    {
        return DB::transaction(function () use ($data) {
            $userId = $this->getAuthenticatedUserId();
            $data['create_uid'] = $userId;
            $data['create_date'] = now();
            $data['write_uid'] = $userId;
            $data['write_date'] = now();
            
            return AccountAccountType::create($data);
        });
    }

    /**
     * Met à jour un type de compte existant
     */
    public function update(int $id, array $data): object
    {
        return DB::transaction(function () use ($id, $data) {
            $accountType = AccountAccountType::findOrFail($id);
            $userId = $this->getAuthenticatedUserId();
            $data['write_uid'] = $userId;
            $data['write_date'] = now();
            
            $accountType->update($data);
            return $accountType->fresh();
        });
    }

    /**
     * Supprime un type de compte
     */
    public function destroy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $accountType = AccountAccountType::findOrFail($id);
            return $accountType->delete();
        });
    }
}

