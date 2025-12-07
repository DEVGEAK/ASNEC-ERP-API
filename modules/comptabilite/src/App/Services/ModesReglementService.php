<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\ModesReglementInterface;
use Asnec\Comptabilite\App\Models\ModesReglement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class ModesReglementService implements ModesReglementInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 'journal'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllModesReglement(int $id = null): mixed
    {
        $modesReglement = ModesReglement::with($this->relations);
        if ($id) {
            return $modesReglement->findOrFail($id);
        }
        return $modesReglement->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createModesReglement(array $data): mixed
    {
        return ModesReglement::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateModesReglement(array $data, int $id): mixed
    {
        $modesReglement = ModesReglement::findOrFail($id);
        $modesReglement->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $modesReglement;
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deleteModesReglement(int $id): mixed
    {
        $modesReglement = ModesReglement::findOrFail($id);
        $modesReglement->update([
            'deleted_by' => $this->getAuthenticatedUserId(),
        ]);
        return $modesReglement->delete();
    }

    /**
     * Filtrer les modes de règlement selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterModesReglement(array $filters = []): Collection
    {
        try {
            $query = ModesReglement::with($this->relations);

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->byName($filters['name']);
            }

            // Filtrer par type
            if (isset($filters['type']) && !empty($filters['type'])) {
                $query->byType($filters['type']);
            }

            // Filtrer par status
            if (isset($filters['status']) && !empty($filters['status'])) {
                $query->byStatus($filters['status']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
                      ->orWhere('type', 'LIKE', "%{$search}%")
                      ->orWhere('status', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Obtenir les statistiques d'un mode de règlement
     * @param int $id
     * @return array
     */
    public function getStats(int $id): array
    {
        try {
            $mode = ModesReglement::findOrFail($id);

            return [
                'status' => $mode->status,
                'type' => $mode->type,
                'delai_encaissement' => $mode->delai_encaissement,
                'frais_fixe' => $mode->frais_fixe,
                'frais_commission' => $mode->frais_commission,
                'total_frais_max' => $mode->frais_fixe + ($mode->frais_commission * 1000), // Exemple pour 1000 unités
                'est_gratuit' => $mode->frais_fixe == 0 && $mode->frais_commission == 0,
                'encaissement_immediat' => $mode->delai_encaissement == 0
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}

