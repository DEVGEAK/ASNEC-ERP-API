<?php

namespace Asnec\Comptabilite\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface ModesReglementInterface
{
    public function getAllModesReglement(int $id = null): mixed;
    public function createModesReglement(array $data): mixed;
    public function updateModesReglement(array $data, int $id): mixed;
    public function deleteModesReglement(int $id): mixed;
    public function filterModesReglement(array $filters = []): Collection;
    public function getStats(int $id): array;
}

