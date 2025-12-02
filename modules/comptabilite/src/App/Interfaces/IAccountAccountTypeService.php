<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IAccountAccountTypeService
{
    /**
     * Récupère tous les types de comptes avec filtres optionnels
     */
    public function all(array $filters = []): array;

    /**
     * Récupère un type de compte par son ID
     */
    public function show(int $id): ?object;

    /**
     * Crée un nouveau type de compte
     */
    public function store(array $data): object;

    /**
     * Met à jour un type de compte existant
     */
    public function update(int $id, array $data): object;

    /**
     * Supprime un type de compte
     */
    public function destroy(int $id): bool;
}

