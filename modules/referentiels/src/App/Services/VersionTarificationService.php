<?php

namespace Asnec\Referentiels\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Referentiels\App\Interfaces\VersionTarificationInterface;
use Asnec\Referentiels\App\Models\VersionTarification;
use Illuminate\Support\Facades\DB;

class VersionTarificationService implements VersionTarificationInterface
{
    use AuthUserTrait;

    /**
     * @param int|null $id
     * @return mixed
     */
    public function getAllVersionTarifications(int $id = null)
    {
        $versionTarifications = VersionTarification::with('tarifications');
        if ($id) {
            return $versionTarifications->findOrFail($id);
        }
        return $versionTarifications->get();
    }

    /**
     * Récupère une version avec ses tarifications et leurs prestations.
     */
    public function getVersionWithTarificationsAndPrestations(int $id)
    {
        return VersionTarification::with([
            'tarifications'=>[
                'prestations.categorie_prestation',
            ]
        ])->findOrFail($id);
    }

    /**
     * @param array $data
     * @return mixed
     */
    public function createVersionTarification(array $data)
    {
        try {
            $versionTarification = VersionTarification::create($data);
            return $versionTarification->load(['tarifications']);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param array $data
     * @param int $id
     * @return mixed
     */
    public function updateVersionTarification(array $data, int $id)
    {
        try {
            $versionTarification = VersionTarification::findOrFail($id);
            $versionTarification->update($data);
            return $versionTarification->load(['tarifications']);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * @param int $id
     * @return mixed
     */
    public function deleteVersionTarification(int $id)
    {
        try {
            $versionTarification = VersionTarification::findOrFail($id);
            $versionTarification->delete();
            return $versionTarification;
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
