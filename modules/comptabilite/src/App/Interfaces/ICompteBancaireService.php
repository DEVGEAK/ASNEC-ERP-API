<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ICompteBancaireService
{
    /**
     * Récupère tous les comptes bancaires avec filtres optionnels
     */
    public function all(array $filters = []): array;

    /**
     * Récupère un compte bancaire par son ID
     */
    public function show(int $id): ?object;

    /**
     * Crée un nouveau compte bancaire
     */
    public function store(array $data): object;

    /**
     * Met à jour un compte bancaire existant
     */
    public function update(int $id, array $data): object;

    /**
     * Supprime un compte bancaire
     */
    public function destroy(int $id): bool;

    /**
     * Récupère uniquement les comptes bancaires actifs
     */
    public function getActives(): array;

    /**
     * Active ou désactive un compte bancaire
     */
    public function toggleActif(int $id): object;
}
