<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ICategorieTiersService
{
    public function getAllCategorieTiers(int $id = null);
    public function createCategorieTiers(array $data);
    public function updateCategorieTiers(array $data, int $id);
    public function deleteCategorieTiers(int $id);
    public function filterCategorieTiers(array $filters = []);
}

