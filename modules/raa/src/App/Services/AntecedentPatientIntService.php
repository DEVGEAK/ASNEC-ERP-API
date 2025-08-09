<?php

namespace Asnec\Raa\App\Services;

use App\Traits\AuthUserTrait;
use Asnec\Raa\App\Interfaces\AntecedentPatientInterface;
use Asnec\Raa\App\Models\AntecedentOrdonnance;
use Asnec\Raa\App\Models\InfosSanitairePatient\Antecedent;
use Illuminate\Support\Facades\DB;

class AntecedentPatientIntService implements AntecedentPatientInterface
{
    use AuthUserTrait;

    /**
     * @param array $antecedentData
     * @param array $ordonanceData
     * @return mixed
     */
    public function createAntecedentPatient(array $antecedentData, array $ordonanceData)
    {
        DB::beginTransaction();
        try {
            // Création d'un antécédent
            $antecedent = Antecedent::create(array_merge($antecedentData, [
                'created_by' => $this->getAuthenticatedUserId()
            ]));

            // Création
            if (!empty($ordonanceData)) {
                foreach ($ordonanceData as $ordonance) {
                    $ordonances = new AntecedentOrdonnance();
                    $ordonances->ant_antecedent_id = $antecedent->id;
                    $ordonances->prestation_id = $ordonance["prestation_id"];
                    $ordonances->posologie = $ordonance["posologie"];
                    $ordonances->qte = $ordonance["qte"];
                    $ordonances->save();
                }
            }
            DB::commit();
            return $antecedent;
            //return $this->getAllAssurancePatients($assurance->id);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
