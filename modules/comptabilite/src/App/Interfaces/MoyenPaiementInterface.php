<?php

namespace Asnec\Comptabilite\App\Interfaces;

use Illuminate\Database\Eloquent\Collection;

interface MoyenPaiementInterface
{
    public function getAllMoyenPaiement(int $id = null): mixed;
    public function createMoyenPaiement(array $data): mixed;
    public function updateMoyenPaiement(array $data, int $id): mixed;
    public function deleteMoyenPaiement(int $id): mixed;
    public function filterMoyenPaiement(array $filters = []): Collection;
    public function getStats(int $id): array;
}

