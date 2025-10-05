<?php

namespace Asnec\Referentiels\App\Interfaces;

interface CategoriePathologieInterface
{
    public function getAllCategoriePathologies(int $id = null);
    public function createCategoriePathologie(array $data);
    public function updateCategoriePathologie(array $data, int $id);
    public function deleteCategoriePathologie(int $id);
}
