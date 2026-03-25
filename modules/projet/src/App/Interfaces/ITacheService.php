<?php

namespace Asnec\Projet\App\Interfaces;

use Asnec\Projet\App\Models\Tache;
use Asnec\Projet\App\Models\TacheAssignation;
use Asnec\Projet\App\Models\TacheDependance;
use Illuminate\Database\Eloquent\Collection;

interface ITacheService
{
    public function lister(int $projetId, array $filtres = []): Collection;
    public function getById(int $id): ?Tache;
    public function getDetail(int $id): ?Tache;
    public function creer(array $data): Tache;
    public function modifier(int $id, array $data): Tache;
    public function supprimer(int $id): bool;
    public function changerStatut(int $id, string $statut): Tache;
    public function deplacerVersPhase(int $id, ?int $phaseId): Tache;
    public function assigner(int $tacheId, int $userId, int $assignedBy): TacheAssignation;
    public function desassigner(int $tacheId, int $userId): bool;
    public function ajouterDependance(int $tacheId, int $predecesseurId, string $type, int $decalageJours): TacheDependance;
    public function supprimerDependance(int $dependanceId): bool;
}
