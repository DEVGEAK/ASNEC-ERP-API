<?php

namespace Asnec\Referentiels\App\Interfaces;

interface MotifUrgenceInterface
{
    public function getAllMotifUrgences();
    public function getMotifUrgence(int $id);
    public function createMotifUrgence(array $data);
    public function updateMotifUrgence(array $data, int $id);
    public function deleteMotifUrgence(int $id);
}