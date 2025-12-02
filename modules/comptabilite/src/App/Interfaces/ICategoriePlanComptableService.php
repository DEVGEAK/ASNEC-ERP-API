<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ICategoriePlanComptableService
{
    public function getAllCategoriePlanComptable(int $id = null);
    public function createCategoriePlanComptable(array $data);
    public function updateCategoriePlanComptable(array $data, int $id);
    public function filterCategoriePlanComptable(array $filters = []);
}

