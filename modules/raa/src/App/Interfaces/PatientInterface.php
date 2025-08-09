<?php

namespace Asnec\Raa\App\Interfaces;
interface PatientInterface
{
    public function getAllPatients();

    public function showToDaysPatients();
    public function searchPatients(array $data);
    public function createPatient(
        array $personneData,
        array $patientData,
        array $assuranceData,
        array $assurancePrestationData,
        array $typePatientData,
        array $patientAssuranceData,
        bool $isAssure = false
    );
    public function updatePatient(int $id, array $personneData, array $patientData);
    public function checkDuplicatePatient(array $criteria, ?int $currentPatientId = null): bool;
    public function createPatientUrgence(array $data);
}
