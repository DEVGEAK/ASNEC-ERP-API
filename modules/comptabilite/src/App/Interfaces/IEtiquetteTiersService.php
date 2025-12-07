<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IEtiquetteTiersService
{
    public function getAllEtiquetteTiers(int $id = null);
    public function createEtiquetteTiers(array $data);
    public function updateEtiquetteTiers(array $data, int $id);
    public function deleteEtiquetteTiers(int $id);
    public function filterEtiquetteTiers(array $filters = []);
}

