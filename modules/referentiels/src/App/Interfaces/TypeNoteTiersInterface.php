<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TypeNoteTiersInterface
{
    public function getAllTypeNoteTiers();
    public function getTypeNoteTiers(int $id);
    public function createTypeNoteTiers(array $data);
    public function updateTypeNoteTiers(array $data, int $id);
    public function deleteTypeNoteTiers(int $id);
}

