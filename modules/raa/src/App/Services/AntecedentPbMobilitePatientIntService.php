<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AntecedentPbMobilitePatientInterface;
use Asnec\Raa\App\Models\InfosSanitairePatient\PbMobilite;
use Exception;
use Illuminate\Support\Facades\DB;

class AntecedentPbMobilitePatientIntService implements AntecedentPbMobilitePatientInterface
{
    use AuthUserTrait;

    public function createPbMobilite(array $antecedentData)
    {
        try {
            $data = PbMobilite::create($antecedentData);
            $data->created_by = $this->getAuthenticatedUserId();
            $data->save();
            return $data;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
