<?php

namespace Asnec\Referentiels\App\Interfaces;

interface VersionTarificationInterface
{
    public function getAllVersionTarifications(int $id = null);
    public function createVersionTarification(array $data);
    public function updateVersionTarification(array $data, int $id);
    public function deleteVersionTarification(int $id);
    public function getVersionWithTarificationsAndPrestations(int $id);
}
