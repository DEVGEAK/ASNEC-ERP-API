<?php

namespace Asnec\Referentiels\App\Interfaces;

interface TarificationInterface
{
    public function getAllTarifications(int $id = null);
    public function createTarification(array $data);
    public function updateTarification(array $data, int $id);
    public function deleteTarification(int $id);
}
