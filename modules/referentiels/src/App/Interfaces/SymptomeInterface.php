<?php

namespace Asnec\Referentiels\App\Interfaces;

interface SymptomeInterface
{
    public function getAllSymptomes(int $id = null);

    public function getSymptomesServices();
    public function createSymptome(array $data);
    public function updateSymptome(array $data, int $id);
    public function deleteSymptome(int $id);
}
