<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\PrestationTarificationInterface;
use Asnec\Raa\App\Models\PrestationTarification;
use Illuminate\Support\Facades\DB;

class PrestationTarificationService implements PrestationTarificationInterface
{
    use AuthUserTrait;

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllPrestationTarifications(int $id = null)
    {
        $prestationTarifications = PrestationTarification::with(['prestation', 'tarification']);
        if ($id) {
            return $prestationTarifications->findOrFail($id);
        }
        return $prestationTarifications->get();
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createPrestationTarification(array $data)
    {
        try {
            // Ajouter date_fin par défaut à +2 ans si elle n'est pas fournie
            if (!isset($data['date_fin']) || empty($data['date_fin'])) {
                $data['date_fin'] = now()->addYears(2)->format('Y-m-d');
            }

            $prestationTarification = PrestationTarification::create($data);
            return $prestationTarification->load(['prestation', 'tarification']);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updatePrestationTarification(array $data, int $id)
    {
        try {
            $prestationTarification = PrestationTarification::findOrFail($id);
            $prestationTarification->update($data);
            return $prestationTarification->load(['prestation', 'tarification']);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deletePrestationTarification(int $id)
    {
        try {
            $prestationTarification = PrestationTarification::findOrFail($id);
            $prestationTarification->delete();
            return $prestationTarification;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param int $prestationId
     * @return mixed
     */
    public function getPrestationTarificationsByPrestation(int $prestationId)
    {
        return PrestationTarification::with(['prestation', 'tarification'])
            ->where('prestation_id', $prestationId)
            ->get();
    }

    /**
     * @param int $tarificationId
     * @return mixed
     */
    public function getPrestationTarificationsByTarification(int $tarificationId)
    {
        return PrestationTarification::with(['prestation', 'tarification'])
            ->where('tarification_id', $tarificationId)
            ->get();
    }

    /**
     * @return mixed
     */
    public function getActivePrestationTarifications()
    {
        return PrestationTarification::with(['prestation', 'tarification'])
            ->where('status', 'active')
            ->get();
    }
}
