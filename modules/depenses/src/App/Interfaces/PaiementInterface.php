<?php

namespace Asnec\Depenses\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface PaiementInterface
{
    public function getAllPaiements(): Collection;
    public function getPaiementById(int $id): mixed;
    public function createPaiement(array $data): mixed;
    public function updatePaiement(array $data, int $id): mixed;
    public function deletePaiement(int $id): bool;
}
