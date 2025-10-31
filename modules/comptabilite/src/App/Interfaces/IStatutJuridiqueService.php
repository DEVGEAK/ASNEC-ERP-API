<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IStatutJuridiqueService
{
    /**
     * Récupère tous les statuts juridiques avec filtres optionnels
     */
    public function all(array $filters = []): array;

    /**
     * Récupère un statut juridique par son ID
     */
    public function show(int $id): ?object;

    /**
     * Crée un nouveau statut juridique
     */
    public function store(array $data): object;

    /**
     * Met à jour un statut juridique existant
     */
    public function update(int $id, array $data): object;

    /**
     * Supprime un statut juridique
     */
    public function destroy(int $id): bool;

    /**
     * Récupère uniquement les statuts actifs
     */
    public function getActifs(): array;

    /**
     * Active ou désactive un statut juridique
     */
    public function toggleActif(int $id): object;
}

