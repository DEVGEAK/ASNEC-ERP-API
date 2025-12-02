<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IPaysService
{
    public function getAllPays();
    public function getPays(int $id);
    public function createPays(array $data);
    public function updatePays(array $data, int $id);
    public function deletePays(int $id);
}

