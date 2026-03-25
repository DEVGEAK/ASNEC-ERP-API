<?php

namespace Asnec\Projet\App\Interfaces;

use Asnec\Projet\App\Models\Jalon;
use Illuminate\Database\Eloquent\Collection;

interface IJalonService
{
    public function lister(int $projetId): Collection;
    public function getById(int $id): ?Jalon;
    public function creer(array $data): Jalon;
    public function modifier(int $id, array $data): Jalon;
    public function supprimer(int $id): bool;
    public function marquerAtteint(int $id): Jalon;
    public function marquerManque(int $id): Jalon;
}
