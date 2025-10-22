<?php

namespace Asnec\Referentiels\App\Interfaces;

interface PaysInterface
{
    public function getAllPays();
    public function getPays(int $id);
    public function createPays(array $data);
    public function updatePays(array $data, int $id);
    public function deletePays(int $id);
}

