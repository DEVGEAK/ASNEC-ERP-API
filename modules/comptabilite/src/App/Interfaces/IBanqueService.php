<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IBanqueService
{
    /**
     * Récupère toutes les banques avec filtres optionnels
     */
    public function all(array $filters = []): array;

    /**
     * Récupère une banque par son ID
     */
    public function show(int $id): ?object;

    /**
     * Crée une nouvelle banque
     */
    public function store(array $data): object;

    /**
     * Met à jour une banque existante
     */
    public function update(int $id, array $data): object;

    /**
     * Supprime une banque
     */
    public function destroy(int $id): bool;

    /**
     * Récupère uniquement les banques actives
     */
    public function getActives(): array;

    /**
     * Active ou désactive une banque
     */
    public function toggleActif(int $id): object;
}
