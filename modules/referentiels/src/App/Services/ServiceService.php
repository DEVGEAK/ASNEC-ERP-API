<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\ServiceInterface;
use Asnec\Referentiels\App\Models\Service;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServiceService implements ServiceInterface
{
    use AuthUserTrait;

    public $relations = ['categoriePrestation', 'prestation', 'createdBy', 'updatedBy'];

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllServices(int $id = null): mixed
    {
        $service = Service::with($this->relations);
        if ($id) {
            return $service->findOrFail($id);
        }
        return $service->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createService(array $data): mixed
    {
        try {
            return DB::transaction(function () use ($data) {
                // 1. Récupérer la catégorie prestation
                $categoriePrestation = \Asnec\Referentiels\App\Models\CategoriePrestation::findOrFail($data['categorie_prestation_id']);
                
                // 2. Créer la prestation
                $prestationData = [
                    'name' => $data['designation'],
                    'description' => $data['description'] ?? null,
                    'designation_commerciale' => $data['designation_commerciale'] ?? null,
                    'type' => 'SERVICE',
                    'tag' => $data['tag'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                    'destine_vente' => $data['destine_vente'] ?? false,
                    'acompte_autorise' => $data['acompte_autorise'] ?? true,
                    'categorie_prestation_id' => $data['categorie_prestation_id'],
                    'created_by' => $this->getAuthenticatedUserId(),
                ];
                
                $prestation = Prestation::create($prestationData);

                // 3. Créer le service avec l'ID de la prestation
                $serviceData = array_merge($data, [
                    'prestation_id' => $prestation->id,
                    'created_by' => $this->getAuthenticatedUserId(),
                ]);

                $service = Service::create($serviceData);

                return $service->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateService(array $data, int $id): mixed
    {
        try {
            return DB::transaction(function () use ($data, $id) {
                $service = Service::findOrFail($id);
                
                // 1. Mettre à jour la prestation associée si elle existe
                if ($service->prestation_id && $service->prestation) {
                    $prestationData = [
                        'name' => $data['designation'],
                        'description' => $data['description'] ?? $service->prestation->description,
                        'is_active' => $data['is_active'] ?? $service->prestation->is_active,
                        'destine_vente' => $data['destine_vente'] ?? $service->prestation->destine_vente,
                        'acompte_autorise' => $data['acompte_autorise'] ?? $service->prestation->acompte_autorise,
                        'updated_by' => $this->getAuthenticatedUserId(),
                    ];
                    
                    // Si la catégorie a changé, mettre à jour categorie_prestation_id
                    if (isset($data['categorie_prestation_id'])) {
                        $prestationData['categorie_prestation_id'] = $data['categorie_prestation_id'];
                    }
                    
                    $service->prestation->update($prestationData);
                }

                // 2. Mettre à jour le service
                $serviceData = array_merge($data, [
                    'updated_by' => $this->getAuthenticatedUserId(),
                ]);

                $service->update($serviceData);

                return $service->load($this->relations);
            });
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @return Collection
     */
    public function getActiveServices(): Collection
    {
        try {
            return Service::with($this->relations)
                ->where('is_active', true)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param int $categoryId
     * @return Collection
     */
    public function getServicesByCategory(int $categoryId): Collection
    {
        try {
            return Service::with($this->relations)
                ->where('categorie_prestation_id', $categoryId)
                ->where('is_active', true)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * @param bool $destineVente
     * @return Collection
     */
    public function getServicesByDestination(bool $destineVente): Collection
    {
        try {
            return Service::with($this->relations)
                ->where('destine_vente', $destineVente)
                ->where('is_active', true)
                ->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }

    /**
     * Filtrer les services selon plusieurs critères
     * @param array $filters
     * @return Collection
     */
    public function filterServices(array $filters = []): Collection
    {
        try {
            $query = Service::with($this->relations);

            // Recherche textuelle
            if (isset($filters['search']) && !empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('designation', 'LIKE', "%{$search}%")
                      ->orWhere('code_service', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%");
                });
            }

            // Filtrer par catégorie
            if (isset($filters['categorie_prestation_id']) && !empty($filters['categorie_prestation_id'])) {
                $query->where('categorie_prestation_id', $filters['categorie_prestation_id']);
            }

            // Filtrer par destination vente
            if (isset($filters['destine_vente'])) {
                $query->where('destine_vente', $filters['destine_vente']);
            }

            // Filtrer par statut actif
            if (isset($filters['is_active'])) {
                $query->where('is_active', $filters['is_active']);
            }

            // Filtrer par service gratuit
            if (isset($filters['is_free'])) {
                $query->where('is_free', $filters['is_free']);
            }

            return $query->get();
        } catch (\Exception $e) {
            Log::channel('asnec-health')->error($e->getMessage(). " ". $e->getTraceAsString(). " ". $e->getFile(). " ". $e->getLine());
            throw $e;
        }
    }
}