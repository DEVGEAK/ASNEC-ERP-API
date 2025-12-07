<?php

namespace Asnec\Comptabilite\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Comptabilite\App\Interfaces\MoyenPaiementInterface;
use Asnec\Comptabilite\App\Models\MoyenPaiement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class MoyenPaiementService implements MoyenPaiementInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by', 'journal'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllMoyenPaiement(int $id = null): mixed
    {
        $moyenPaiement = MoyenPaiement::with($this->relations);
        if ($id) {
            return $moyenPaiement->findOrFail($id);
        }
        return $moyenPaiement->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createMoyenPaiement(array $data): mixed
    {
        return MoyenPaiement::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateMoyenPaiement(array $data, int $id): mixed
    {
        $moyenPaiement = MoyenPaiement::findOrFail($id);
        $moyenPaiement->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $moyenPaiement;
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deleteMoyenPaiement(int $id): mixed
    {
        $moyenPaiement = MoyenPaiement::findOrFail($id);
        $moyenPaiement->update([
            'deleted_by' => $this->getAuthenticatedUserId(),
        ]);
        return $moyenPaiement->delete();
    }

    /**
     * Filtrer les moyens de paiement selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterMoyenPaiement(array $filters = []): Collection
    {
        try {
            $query = MoyenPaiement::with($this->relations);

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->byName($filters['name']);
            }

            // Filtrer par status
            if (isset($filters['status']) && !empty($filters['status'])) {
                $query->byStatus($filters['status']);
            }

            // Filtrer par journal_id
            if (isset($filters['journal_id']) && !empty($filters['journal_id'])) {
                $query->where('journal_id', $filters['journal_id']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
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
     * Obtenir les statistiques d'un moyen de paiement
     * @param int $id
     * @return array
     */
    public function getStats(int $id): array
    {
        try {
            $moyen = MoyenPaiement::with('journal')->findOrFail($id);

            return [
                'status' => $moyen->status,
                'journal' => $moyen->journal ? $moyen->journal->name : null,
                'journal_code' => $moyen->journal ? $moyen->journal->code : null,
                'has_journal' => $moyen->journal_id !== null,
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}

