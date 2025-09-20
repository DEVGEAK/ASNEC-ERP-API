<?php

namespace Asnec\Consultations\App\Interfaces;

interface ReferenceInterface
{
    public function getAllReferences();
    public function getReferencesByType(string $type);
    public function getReferenceById(int $id);
    public function createReference(array $data);
    public function updateReference(array $data, int $id);
    public function deleteReference(int $id);
} 