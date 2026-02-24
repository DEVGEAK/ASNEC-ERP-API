<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Models\RaisonGagne;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class RaisonGagneService
{
    use AuthUserTrait;

    public function getAllRaisonsGagne(): LengthAwarePaginator
    {
        $query = RaisonGagne::query();

        // Filtres
        if (request()->has('actif') && request()->actif !== null) {
            $query->where('actif', request()->boolean('actif'));
        }

        if (request()->has('search') && !empty(request()->search)) {
            $query->byName(request()->search);
        }

        // Tri
        $sortBy = request()->get('sort_by', 'created_at');
        $sortOrder = request()->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);
        $query->orderByDesc('id');

        // Pagination
        $perPage = min(request()->get('per_page', 15), 100);

        return $query->paginate($perPage);
    }

    public function getRaisonGagneById(int $id): RaisonGagne
    {
        return RaisonGagne::with(['createdBy', 'updatedBy'])
            ->findOrFail($id);
    }

    public function createRaisonGagne(array $data): RaisonGagne
    {
        $data['created_by'] = $this->getAuthenticatedUserId();
        $data['actif'] = $data['actif'] ?? true;

        return RaisonGagne::create($data);
    }

    public function updateRaisonGagne(array $data, int $id): RaisonGagne
    {
        $raisonGagne = RaisonGagne::findOrFail($id);

        $data['updated_by'] = $this->getAuthenticatedUserId();

        $raisonGagne->update($data);

        return $raisonGagne;
    }

    public function deleteRaisonGagne(int $id): bool
    {
        $raisonGagne = RaisonGagne::findOrFail($id);

        return $raisonGagne->delete();
    }

    public function getActiveRaisonsGagne(): Collection
    {
        return RaisonGagne::actifs()
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
    }

    public function toggleStatus(int $id): RaisonGagne
    {
        $raisonGagne = RaisonGagne::findOrFail($id);

        $raisonGagne->update([
            'actif' => !$raisonGagne->actif,
            'updated_by' => $this->getAuthenticatedUserId()
        ]);

        return $raisonGagne;
    }

    public function getStatistics(): array
    {
        return [
            'total' => RaisonGagne::count(),
            'actifs' => RaisonGagne::actifs()->count(),
            'inactifs' => RaisonGagne::where('actif', false)->count()
        ];
    }
}

