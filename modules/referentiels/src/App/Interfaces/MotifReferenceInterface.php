<?php

namespace Asnec\Referentiels\App\Interfaces;

interface MotifReferenceInterface
{
    public function getAllMotifReferences();
    public function getMotifReference(int $id);
    public function createMotifReference(array $data);
    public function updateMotifReference(array $data, int $id);
    public function deleteMotifReference(int $id);
}