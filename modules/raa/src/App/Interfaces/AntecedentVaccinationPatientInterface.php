<?php

namespace Asnec\Raa\App\Interfaces;

interface AntecedentVaccinationPatientInterface
{
    public function createAntVaccination(
        array $antecedentData
    );
}
