<?php

namespace Asnec\Referentiels\App\Interfaces;

interface CategoriePlainteInterface
{
    public function getAllCategoriePlaintes(int $id = null);
    public function createCategoriePlainte(array $data);
    public function updateCategoriePlainte(array $data, int $id);
    public function deleteCategoriePlainte(int $id);
}
