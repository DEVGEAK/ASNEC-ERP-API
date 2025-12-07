<?php

namespace Asnec\Comptabilite\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface ConditionsReglementInterface
{
    public function getAllConditionsReglement(int $id = null): mixed;
    public function createConditionsReglement(array $data): mixed;
    public function updateConditionsReglement(array $data, int $id): mixed;
    public function deleteConditionsReglement(int $id): mixed;
    public function filterConditionsReglement(array $filters = []): Collection;
    public function getStats(int $id): array;
}

