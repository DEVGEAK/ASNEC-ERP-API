<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\TarificationInterface;
use Asnec\Referentiels\App\Models\Tarification;
use Illuminate\Support\Facades\DB;

class TarificationService implements TarificationInterface
{
    use AuthUserTrait;
    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllTarifications(int $id = null)
    {
        $tarifications = Tarification::with('prestations');
        if ($id) {
            return $tarifications->findOrFail($id);
        }
        return $tarifications->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createTarification(array $data)
    {
        DB::beginTransaction();

        try {
            $tarificationData = collect($data)->except('prestations')->toArray();

            $tarification = Tarification::create($tarificationData);

            $prestations = collect($data['prestations'])->mapWithKeys(function ($prestation) {
                return [$prestation['id'] => ['is_active' => $prestation['is_active']]];
            });

            $tarification->prestations()->attach($prestations);

            DB::commit();

            return $tarification->load(['prestations']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateTarification(array $data, int $id)
    {
        DB::beginTransaction();

        try {
            $tarificationData = collect($data)->except('prestations')->toArray();

            $tarification = Tarification::findOrFail($id);

            $tarification->update($tarificationData);

            $prestations = collect($data['prestations'])->mapWithKeys(function ($prestation) {
                return [$prestation['id'] => ['is_active' => $prestation['is_active']]];
            });

            $tarification->prestations()->sync($prestations);

            DB::commit();

            return $tarification->load(['prestations']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deleteTarification(int $id)
    {
        try {
            $tarification = Tarification::findOrFail($id);
            $tarification->prestations()->detach();
            $tarification->delete();
            return $tarification;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
