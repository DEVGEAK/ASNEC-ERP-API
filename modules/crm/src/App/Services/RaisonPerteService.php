<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Models\RaisonPerte;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class RaisonPerteService
{
    use AuthUserTrait;

    public function getAllRaisonsPerte(): LengthAwarePaginator
    {
        $query = RaisonPerte::query();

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

    public function getRaisonPerteById(int $id): RaisonPerte
    {
        return RaisonPerte::with(['createdBy', 'updatedBy'])
            ->findOrFail($id);
    }

    public function createRaisonPerte(array $data): RaisonPerte
    {
        $data['created_by'] = $this->getAuthenticatedUserId();
        $data['actif'] = $data['actif'] ?? true;

        return RaisonPerte::create($data);
    }

    public function updateRaisonPerte(array $data, int $id): RaisonPerte
    {
        $raisonPerte = RaisonPerte::findOrFail($id);

        $data['updated_by'] = $this->getAuthenticatedUserId();

        $raisonPerte->update($data);

        return $raisonPerte;
    }

    public function deleteRaisonPerte(int $id): bool
    {
        $raisonPerte = RaisonPerte::findOrFail($id);

        return $raisonPerte->delete();
    }

    public function getActiveRaisonsPerte(): Collection
    {
        return RaisonPerte::actifs()
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
    }

    public function toggleStatus(int $id): RaisonPerte
    {
        $raisonPerte = RaisonPerte::findOrFail($id);

        $raisonPerte->update([
            'actif' => !$raisonPerte->actif,
            'updated_by' => $this->getAuthenticatedUserId()
        ]);

        return $raisonPerte;
    }

    public function getStatistics(): array
    {
        return [
            'total' => RaisonPerte::count(),
            'actifs' => RaisonPerte::actifs()->count(),
            'inactifs' => RaisonPerte::where('actif', false)->count()
        ];
    }
}
