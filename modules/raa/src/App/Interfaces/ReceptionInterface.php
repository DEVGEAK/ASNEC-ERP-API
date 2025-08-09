<?php

namespace Asnec\Raa\App\Interfaces;

interface ReceptionInterface
{
    public function getAllReceptions();

    public function getAllReceptionsServices();
    public function showToDaysReceptions();
    public function searchReceptions(array $data);
    public function createReception(array $receptionData, array $prestations, array $admissionData);
    public function updateReception(int $id, array $receptionData, array $prestations = [], array $admissionData = []);
}
