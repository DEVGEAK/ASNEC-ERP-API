<?php

namespace Asnec\Projet\App\Interfaces;

use Asnec\Projet\App\Models\ProjetEtiquette;
use Illuminate\Database\Eloquent\Collection;

interface IEtiquetteService
{
    public function lister(int $projetId): Collection;
    public function creer(array $data): ProjetEtiquette;
    public function modifier(int $id, array $data): ProjetEtiquette;
    public function supprimer(int $id): bool;
    public function attacherATache(int $tacheId, int $etiquetteId): bool;
    public function detacherDeTache(int $tacheId, int $etiquetteId): bool;
}
