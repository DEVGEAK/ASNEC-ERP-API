<?php

namespace Asnec\Etablissement\App\Interfaces;

interface PeriodeInterface
{
    public function getAllPeriodes(int $id = null): mixed;
    public function createPeriode(array $data): mixed;
    public function updatePeriode(array $data, int $id): mixed;
    public function deletePeriode(int $id): bool;
}

