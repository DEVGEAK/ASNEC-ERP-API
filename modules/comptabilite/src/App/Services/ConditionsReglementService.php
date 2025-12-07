<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\ConditionsReglementInterface;
use Asnec\Comptabilite\App\Models\ConditionsReglement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class ConditionsReglementService implements ConditionsReglementInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllConditionsReglement(int $id = null): mixed
    {
        $conditionsReglement = ConditionsReglement::with($this->relations);
        if ($id) {
            return $conditionsReglement->findOrFail($id);
        }
        return $conditionsReglement->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createConditionsReglement(array $data): mixed
    {
        return ConditionsReglement::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateConditionsReglement(array $data, int $id): mixed
    {
        $conditionsReglement = ConditionsReglement::findOrFail($id);
        $conditionsReglement->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $conditionsReglement;
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deleteConditionsReglement(int $id): mixed
    {
        $conditionsReglement = ConditionsReglement::findOrFail($id);
        $conditionsReglement->update([
            'deleted_by' => $this->getAuthenticatedUserId(),
        ]);
        return $conditionsReglement->delete();
    }

    /**
     * Filtrer les conditions de règlement selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterConditionsReglement(array $filters = []): Collection
    {
        try {
            $query = ConditionsReglement::with($this->relations);

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->byName($filters['name']);
            }

            // Filtrer par nombre de jours
            if (isset($filters['nombre_jours']) && !empty($filters['nombre_jours'])) {
                $query->byNombreJours($filters['nombre_jours']);
            }

            // Filtrer par status
            if (isset($filters['status']) && !empty($filters['status'])) {
                $query->byStatus($filters['status']);
            }

            // Filtrer par fin de mois
            if (isset($filters['fin_mois']) && $filters['fin_mois'] !== null) {
                if ($filters['fin_mois'] === true || $filters['fin_mois'] === 'true' || $filters['fin_mois'] === 1) {
                    $query->finMois();
                } else {
                    $query->pasFinMois();
                }
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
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
     * Obtenir les statistiques d'une condition de règlement
     * @param int $id
     * @return array
     */
    public function getStats(int $id): array
    {
        try {
            $condition = ConditionsReglement::findOrFail($id);

            return [
                'status' => $condition->status,
                'nombre_jours' => $condition->nombre_jours,
                'fin_mois' => $condition->fin_mois,
                'type_paiement' => $condition->fin_mois ? 'Fin de mois' : 'Date fixe',
                'delai_maximum' => $condition->fin_mois ? $condition->nombre_jours + 31 : $condition->nombre_jours,
                'paiement_immediat' => $condition->nombre_jours == 0 && !$condition->fin_mois,
                'paiement_differe' => $condition->nombre_jours > 0 || $condition->fin_mois
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}

