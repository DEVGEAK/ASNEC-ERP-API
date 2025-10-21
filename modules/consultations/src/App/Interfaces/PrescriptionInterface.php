<?php

namespace Asnec\Consultations\App\Interfaces;

interface PrescriptionInterface
{
    /**
     * Récupérer toutes les prescriptions d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getAllPrescriptions(int $consultationId): array;

    /**
     * Récupérer les ordonnances d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getOrdonnances(int $consultationId): array;

    /**
     * Récupérer les prescriptions d'examens d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getPrescriptionExamens(int $consultationId): array;

    /**
     * Récupérer les prescriptions de soins d'une consultation
     *
     * @param int $consultationId
     * @return array
     */
    public function getPrescriptionSoins(int $consultationId): array;
}
