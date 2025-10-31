<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ICaisseService
{
    /**
     * Récupère toutes les caisses avec filtres optionnels
     */
    public function all(array $filters = []): array;

    /**
     * Récupère une caisse par son ID
     */
    public function show(int $id): ?object;

    /**
     * Crée une nouvelle caisse
     */
    public function store(array $data): object;

    /**
     * Met à jour une caisse existante
     */
    public function update(int $id, array $data): object;

    /**
     * Supprime une caisse
     */
    public function destroy(int $id): bool;

    /**
     * Récupère uniquement les caisses actives
     */
    public function getActives(): array;

    /**
     * Active ou désactive une caisse
     */
    public function toggleActif(int $id): object;

    /**
     * Récupère les types de caisses disponibles
     */
    public function getTypes(): array;
}

