<?php

namespace Asnec\Referentiels\App\Interfaces;

interface PrestationTarificationInterface
{
    public function getAllPrestationTarifications(int $id = null);
    public function createPrestationTarification(array $data);
    public function updatePrestationTarification(array $data, int $id);
    public function deletePrestationTarification(int $id);
    public function getPrestationTarificationsByPrestation(int $prestationId);
    public function getPrestationTarificationsByTarification(int $tarificationId);
    public function getActivePrestationTarifications();
}
