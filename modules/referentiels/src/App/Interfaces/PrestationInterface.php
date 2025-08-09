<?php

namespace Asnec\Referentiels\App\Interfaces;

interface PrestationInterface
{
    public function getAllPrestations(int $id = null);

    public function getPrestationByTypePresation(int $id);
    public function createPrestation(array $data);
    public function updatePrestation(array $data, int $id);
    public function deletePrestation(int $id);
}
