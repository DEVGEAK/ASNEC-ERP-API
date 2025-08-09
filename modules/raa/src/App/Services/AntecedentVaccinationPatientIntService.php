<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AntecedentHabitudeViePatientInterface;
use Asnec\Raa\App\Interfaces\AntecedentPatientInterface;
use Asnec\Raa\App\Interfaces\AntecedentPbMobilitePatientInterface;
use Asnec\Raa\App\Interfaces\AntecedentVaccinationPatientInterface;
use Asnec\Raa\App\Models\InfosSanitairePatient\AntVaccination;
use Asnec\Raa\App\Models\InfosSanitairePatient\HabitudeVie;
use Asnec\Raa\App\Models\InfosSanitairePatient\PbMobilite;
use Exception;
use Illuminate\Support\Facades\DB;

class AntecedentVaccinationPatientIntService implements AntecedentVaccinationPatientInterface
{
    use AuthUserTrait;

    /**
     * @param array $antecedentData
     * @return mixed
     */
    public function createAntVaccination(array $antecedentData): mixed
    {
        try {
            $data = AntVaccination::create($antecedentData);
            $data->created_by = $this->getAuthenticatedUserId();
            $data->save();
            return $data;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
