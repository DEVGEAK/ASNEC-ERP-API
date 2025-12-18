<?php

namespace Asnec\Etablissement\App\Interfaces;

interface MatiereInterface
{
    public function getAllMatieres(int $id = null);
    public function createMatiere(array $data);
    public function updateMatiere(array $data, int $id);
    public function deleteMatiere(int $id);
}

