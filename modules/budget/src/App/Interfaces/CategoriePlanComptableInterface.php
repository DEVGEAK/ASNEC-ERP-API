<?php

namespace Asnec\Budget\App\Interfaces;

interface CategoriePlanComptableInterface
{
    public function getAllCategoriePlanComptable(int $id = null);
    public function createCategoriePlanComptable(array $data);
    public function updateCategoriePlanComptable(array $data, int $id);
    public function filterCategoriePlanComptable(array $filters = []);
}