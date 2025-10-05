<?php

namespace Asnec\Referentiels\App\Interfaces;

interface CategorieSymptomeInterface
{
    public function getAllCategorieSymptomes(int $id = null);
    public function createCategorieSymptome(array $data);
    public function updateCategorieSymptome(array $data, int $id);
    public function deleteCategorieSymptome(int $id);
}
