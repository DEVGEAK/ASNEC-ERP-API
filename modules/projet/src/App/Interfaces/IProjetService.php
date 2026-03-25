<?php

namespace Asnec\Projet\App\Interfaces;

use Asnec\Projet\App\Models\Projet;
use Illuminate\Database\Eloquent\Collection;

interface IProjetService
{
    public function lister(int $entrepriseId, array $filtres = []): Collection;
    public function getById(int $id): ?Projet;
    public function getDetail(int $id): ?Projet;
    public function creer(array $data): Projet;
    public function modifier(int $id, array $data): Projet;
    public function supprimer(int $id): bool;
    public function archiver(int $id): Projet;
    public function restaurer(int $id): Projet;
    public function recalculerAvancement(int $id): Projet;
    public function getFeuillesDeRoute(int $projetId): Collection;
}
