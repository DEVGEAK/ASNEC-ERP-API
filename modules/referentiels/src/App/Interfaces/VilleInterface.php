<?php

namespace Asnec\Referentiels\App\Interfaces;

interface VilleInterface
{
    public function getAllVilles();
    public function getVille(int $id);
    public function createVille(array $data);
    public function updateVille(array $data, int $id);
    public function deleteVille(int $id);
    public function getVillesByPays(int $paysId);
}

