<?php

namespace Asnec\Crm\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Crm\App\Interfaces\ObjetRelanceInterface;
use Asnec\Crm\App\Models\ObjetRelance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ObjetRelanceService implements ObjetRelanceInterface
{
    use AuthUserTrait;

    public function getAllObjetRelances(): LengthAwarePaginator
    {
        $query = ObjetRelance::query();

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

    public function getObjetRelanceById(int $id): ObjetRelance
    {
        return ObjetRelance::with(['created_by', 'updated_by', 'suivis'])
            ->findOrFail($id);
    }

    public function createObjetRelance(array $data): ObjetRelance
    {
        $data['created_by'] = $this->getAuthenticatedUserId();
        $data['actif'] = $data['actif'] ?? true;

        return ObjetRelance::create($data);
    }

    public function updateObjetRelance(array $data, int $id): ObjetRelance
    {
        $objetRelance = ObjetRelance::findOrFail($id);

        $data['updated_by'] = $this->getAuthenticatedUserId();

        $objetRelance->update($data);

        return $objetRelance;
    }

    public function deleteObjetRelance(int $id): bool
    {
        $objetRelance = ObjetRelance::findOrFail($id);

        // Vérifier s'il y a des suivis associés
        if ($objetRelance->suivis()->count() > 0) {
            throw new \Exception('Impossible de supprimer cet objet de relance car il est utilisé par des suivis.');
        }

        return $objetRelance->delete();
    }

    public function getActiveObjetRelances(): Collection
    {
        return ObjetRelance::actifs()
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
    }

    public function toggleStatus(int $id): ObjetRelance
    {
        $objetRelance = ObjetRelance::findOrFail($id);

        $objetRelance->update([
            'actif' => !$objetRelance->actif,
            'updated_by' => $this->getAuthenticatedUserId()
        ]);

        return $objetRelance;
    }

    public function getStatistics(): array
    {
        return [
            'total' => ObjetRelance::count(),
            'actifs' => ObjetRelance::actifs()->count(),
            'inactifs' => ObjetRelance::where('actif', false)->count(),
            'avec_suivis' => ObjetRelance::has('suivis')->count(),
            'sans_suivis' => ObjetRelance::doesntHave('suivis')->count()
        ];
    }
}

