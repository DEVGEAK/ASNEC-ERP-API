<?php

namespace Asnec\Budget\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Budget\App\Interfaces\ExercicesInterface;
use Asnec\Budget\App\Models\Exercices;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class ExercicesService implements ExercicesInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllExercices(int $id = null): mixed
    {
        $exercices = Exercices::with($this->relations);
        if ($id) {
            return $exercices->findOrFail($id);
        }
        return $exercices->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createExercices(array $data): mixed
    {
        return Exercices::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateExercices(array $data, int $id): mixed
    {
        $exercices = Exercices::findOrFail($id);
        $exercices->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
        ]));
        return $exercices;
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deleteExercices(int $id): mixed
    {
        $exercices = Exercices::findOrFail($id);
        $exercices->update([
            'deleted_by' => $this->getAuthenticatedUserId(),
        ]);
        return $exercices->delete();
    }

    /**
     * Filtrer les exercices selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterExercices(array $filters = []): Collection
    {
        try {
            $query = Exercices::with($this->relations);

            // Filtrer par nom
            if (isset($filters['name']) && !empty($filters['name'])) {
                $query->byName($filters['name']);
            }

            // Filtrer par statut
            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            // Filtrer par devise
            if (isset($filters['devise']) && !empty($filters['devise'])) {
                $query->byDevise($filters['devise']);
            }

            // Filtrer par année
            if (isset($filters['annee']) && !empty($filters['annee'])) {
                $query->whereYear('date_debut', $filters['annee']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                      ->orWhere('code', 'LIKE', "%{$search}%")
                      ->orWhere('devise', 'LIKE', "%{$search}%")
                      ->orWhere('statut', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Obtenir les statistiques d'un exercice
     * @param int $id
     * @return array
     */
    public function getStats(int $id): array
    {
        try {
            $exercice = Exercices::findOrFail($id);

            return [
                'duree_jours' => $exercice->date_debut->diffInDays($exercice->date_fin),
                'duree_mois' => $exercice->date_debut->diffInMonths($exercice->date_fin),
                'est_actuel' => $exercice->date_debut <= now() && $exercice->date_fin >= now(),
                'est_futur' => $exercice->date_debut > now(),
                'est_passe' => $exercice->date_fin < now(),
                'statut' => $exercice->statut,
                'solde_ouverture' => $exercice->solde_ouverture,
                'devise' => $exercice->devise
            ];
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}