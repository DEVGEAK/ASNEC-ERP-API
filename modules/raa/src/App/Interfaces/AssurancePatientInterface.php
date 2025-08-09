<?php

namespace Asnec\Raa\App\Interfaces;

interface AssurancePatientInterface
{
    /**
     * Récupère toutes les assurances patients ou une spécifique
     */
    public function getAllAssurancePatients(int $id = null);

    /**
     * Crée une nouvelle assurance patient
     */
    public function createAssurancePatient(
        array $assuranceData,
        array $patientAssuranceData,
        array $assurancePrestationData,
        array $typePatientData
    );

    /**
     * Met à jour une assurance patient existante
     */
    public function updateAssurancePatient(
        int $id,
        array $assuranceData,
        array $patientAssuranceData,
        array $assurancePrestationData,
        array $typePatientData
    );

    /**
     * Supprime une assurance patient
     */
    public function deleteAssurancePatient(int $id);

    /**
     * Recherche des assurances patients selon des critères
     */
    public function searchAssurancePatients(array $criteria);
}
