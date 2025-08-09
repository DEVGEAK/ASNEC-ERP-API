<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Models\Patient;
use Asnec\Referentiels\App\Interfaces\PrestationInterface;
use Asnec\Referentiels\App\Models\Prestation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PrestationService implements PrestationInterface
{
    use AuthUserTrait;

    public $relations = ['departments',
        'tarifications',
        'categorie_prestation',
        'current_tarification'
    ];
    public function getAllPrestations(int $id = null): \Illuminate\Database\Eloquent\Collection
    {
        $prestations = Prestation::with($this->relations);
        if ($id) {
            $prestations->findOrFail($id);
        }
        return $prestations->get();
    }


    public function createPrestation(array $data)
    {
        DB::beginTransaction();

        try {
            // Extraire les données de prestation
            $prestationData = collect($data)->except(['departments', 'tarifications'])->toArray();

            // Créer la prestation
            $prestation = Prestation::create(array_merge($prestationData, [
                'created_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['name']),
            ]));

            // Traiter les départements
            if (!empty($data['departments'])) {
                $departments = collect($data['departments'])->mapWithKeys(function ($department) {
                    return [$department['id'] => ['is_active' => $department['is_active']]];
                });
                $prestation->departments()->attach($departments);
            }

            // Traiter les tarifications
            if (!empty($data['tarifications'])) {
                $tarifications = collect($data['tarifications'])->mapWithKeys(function ($tarification) {
                    if (!isset($tarification['id'])) {
                        throw new \Exception("Chaque tarification doit avoir un 'id'");
                    }

                    return [
                        $tarification['id'] => [
                            'status' => $tarification['status'],
                            'type_tarif' => $tarification['type_tarif'],
                            'date_debut' => $tarification['date_debut'],
                            'date_fin' => $tarification['date_fin'],
                        ]
                    ];
                });

                $prestation->tarifications()->attach($tarifications);
            }

            DB::commit();

            return $prestation->load($this->relations);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }



    public function updatePrestation(array $data, int $id)
    {
        DB::beginTransaction();

        try {
            $prestationData = collect($data)->except('departments')->toArray();

            $prestation = Prestation::findOrFail($id);
            $prestation->update(array_merge($prestationData, [
                'updated_by' => $this->getAuthenticatedUserId(),
                'slug' => Str::slug($data['name']),
            ]));

            $departments = collect($data['departments'])->mapWithKeys(function ($department) {
                return [$department['id'] => ['is_active' => $department['is_active']]];
            });

            $prestation->departments()->sync($departments);

            DB::commit();

            return $prestation->load(['departments', 'tarifications', 'categorie_prestation']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function getPrestationByTypePresation(int $id): mixed
    {
        try {
            return Prestation::where('type_prestation_id', $id)->get();
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deletePrestation(int $id): mixed
    {
        try {
            $prestation = Prestation::findOrFail($id);
            $prestation->delete();
            return $prestation;
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
