<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AntecedentPbSensorielPatientInterface;
use Asnec\Raa\App\Models\InfosSanitairePatient\PbSensoriel;
use Exception;
use Illuminate\Support\Facades\DB;

class AntecedentPbSensorielPatientIntService implements AntecedentPbSensorielPatientInterface
{
    use AuthUserTrait;

    public function createPbSensoriel(array $antecedentData)
    {
        try {
            $data = PbSensoriel::create($antecedentData);
            $data->created_by = $this->getAuthenticatedUserId();
            $data->save();
            return $data;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
