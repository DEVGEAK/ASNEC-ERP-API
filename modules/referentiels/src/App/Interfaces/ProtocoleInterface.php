<?php

namespace Asnec\Referentiels\App\Interfaces;

interface ProtocoleInterface
{
    public function getAllProtocoles(int $id = null);
    public function createProtocole(array $data);
    public function updateProtocole(array $data, int $id);
    public function deleteProtocole(int $id): bool;
}
