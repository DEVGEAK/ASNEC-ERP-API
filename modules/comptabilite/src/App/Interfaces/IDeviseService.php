<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IDeviseService
{
    /**
     * Récupère toutes les devises avec filtres optionnels
     */
    public function all(array $filters = []): array;

    /**
     * Récupère une devise par son ID
     */
    public function show(int $id): ?object;

    /**
     * Crée une nouvelle devise
     */
    public function store(array $data): object;

    /**
     * Met à jour une devise existante
     */
    public function update(int $id, array $data): object;

    /**
     * Supprime une devise
     */
    public function destroy(int $id): bool;

    /**
     * Récupère uniquement les devises actives
     */
    public function getActives(): array;

    /**
     * Active ou désactive une devise
     */
    public function toggleActif(int $id): object;
}

