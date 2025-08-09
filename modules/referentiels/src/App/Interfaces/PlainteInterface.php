<?php

namespace Asnec\Referentiels\App\Interfaces;

interface PlainteInterface
{
    public function getAllPlaintes(int $id = null);

    public function getPlainteServices();
    public function createPlainte(array $data);
    public function updatePlainte(array $data, int $id);
    public function deletePlainte(int $id);
}
