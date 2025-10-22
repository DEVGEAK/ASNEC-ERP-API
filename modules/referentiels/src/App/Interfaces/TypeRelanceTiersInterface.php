<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TypeRelanceTiersInterface
{
    public function getAllTypeRelanceTiers();
    public function getTypeRelanceTiers(int $id);
    public function createTypeRelanceTiers(array $data);
    public function updateTypeRelanceTiers(array $data, int $id);
    public function deleteTypeRelanceTiers(int $id);
}

