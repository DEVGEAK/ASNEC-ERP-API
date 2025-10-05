<?php

namespace Asnec\Referentiels\App\Interfaces;

interface VersionProtocoleInterface
{
    public function getAllVersionsProtocole(int $id = null);
    public function createVersionProtocole(array $data);
    public function updateVersionProtocole(array $data, int $id);
    public function deleteVersionProtocole(int $id): bool;
}
