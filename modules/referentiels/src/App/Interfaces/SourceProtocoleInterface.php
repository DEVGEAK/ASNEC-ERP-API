<?php

namespace Asnec\Referentiels\App\Interfaces;

interface SourceProtocoleInterface
{
    public function getAllSourcesProtocole(int $id = null);
    public function createSourceProtocole(array $data);
    public function updateSourceProtocole(array $data, int $id);
    public function deleteSourceProtocole(int $id): bool;
}
