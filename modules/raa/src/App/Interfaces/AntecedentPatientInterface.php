<?php

namespace Asnec\Raa\App\Interfaces;

interface AntecedentPatientInterface
{
    /**
     * Crée un antécédent patient
     */
    public function createAntecedentPatient(
        array $antecedentData, array $ordonanceData
    );
}
