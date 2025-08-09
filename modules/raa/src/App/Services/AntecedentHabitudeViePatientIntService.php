<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AntecedentHabitudeViePatientInterface;
use Asnec\Raa\App\Models\InfosSanitairePatient\HabitudeVie;
use Exception;
use Illuminate\Support\Facades\DB;

class AntecedentHabitudeViePatientIntService implements AntecedentHabitudeViePatientInterface
{
    use AuthUserTrait;

    public function createHabitudeVie(array $antecedentData)
    {
        try {
            $habitude_vie = HabitudeVie::create($antecedentData);
            $habitude_vie->created_by = $this->getAuthenticatedUserId();
            $habitude_vie->save();
            return $habitude_vie;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
