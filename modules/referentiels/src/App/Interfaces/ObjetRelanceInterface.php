<?php

namespace Asnec\Referentiels\App\Interfaces;

interface ObjetRelanceInterface
{
    public function getAllObjetRelances();
    public function getObjetRelanceById(int $id);
    public function createObjetRelance(array $data);
    public function updateObjetRelance(array $data, int $id);
    public function deleteObjetRelance(int $id): bool;
    public function getActiveObjetRelances();
    public function toggleStatus(int $id);
    public function getStatistics();
}
