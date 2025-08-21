<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\TiersInterface;
use Asnec\Referentiels\App\Models\Tiers;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TiersService implements TiersInterface
{
    use AuthUserTrait;

    public $relations = ['created_by', 'updated_by'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllTiers(int $id = null): mixed
    {
        $tiers = Tiers::with($this->relations);
        if ($id) {
            return $tiers->findOrFail($id);
        }
        return $tiers->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createTiers(array $data): mixed
    {
        return Tiers::create(array_merge($data, [
            'created_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['raison_sociale']) ? Str::slug($data['raison_sociale']) : null,
        ]));
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateTiers(array $data, int $id): mixed
    {
        $tiers = Tiers::findOrFail($id);
        $tiers->update(array_merge($data, [
            'updated_by' => $this->getAuthenticatedUserId(),
            //'slug' => isset($data['raison_sociale']) ? Str::slug($data['raison_sociale']) : $tiers->slug,
        ]));
        return $tiers;
    }

    /**
     * @param string $type
     * @return Collection
     */
    public function getTiersByType(string $type): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->byType($type)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getActiveTiers(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->actifs()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getClients(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->clients()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getProspects(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->prospects()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getFournisseurs(): Collection
    {
        try {
            return Tiers::with($this->relations)
                ->fournisseurs()
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les tiers selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterTiers(array $filters = []): Collection
    {
        try {
            $query = Tiers::with($this->relations);

            // Filtrer par statut actif
            if (isset($filters['actif']) && $filters['actif'] !== null) {
                $query->where('actif', (bool)$filters['actif']);
            }

            // Filtrer par type
            if (isset($filters['type']) && !empty($filters['type'])) {
                $query->byType($filters['type']);
            }

            // Filtrer par type de personne
            if (isset($filters['type_personne']) && !empty($filters['type_personne'])) {
                $query->byTypePersonne($filters['type_personne']);
            }

            // Filtrer par statut
            if (isset($filters['statut']) && !empty($filters['statut'])) {
                $query->byStatut($filters['statut']);
            }

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('raison_sociale', 'LIKE', "%{$search}%")
                      ->orWhere('code_tiers', 'LIKE', "%{$search}%")
                      ->orWhere('email', 'LIKE', "%{$search}%")
                      ->orWhere('telephone', 'LIKE', "%{$search}%")
                      ->orWhere('contact_principal', 'LIKE', "%{$search}%");
                });
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}
