<?php

namespace Asnec\Projet\App\Interfaces;

use Asnec\Projet\App\Models\Phase;
use Illuminate\Database\Eloquent\Collection;

interface IPhaseService
{
    public function lister(int $projetId): Collection;
    public function getById(int $id): ?Phase;
    public function creer(array $data): Phase;
    public function modifier(int $id, array $data): Phase;
    public function supprimer(int $id): bool;
    public function reordonner(int $projetId, array $ordre): bool;
}
