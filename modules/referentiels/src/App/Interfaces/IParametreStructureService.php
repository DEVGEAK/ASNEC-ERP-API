<?php

namespace Asnec\Referentiels\App\Interfaces;

interface IParametreStructureService
{
    /**
     * Récupère tous les paramètres de structure avec filtres optionnels
     *
     * @param array $filters
     * @return array
     */
    public function getAllParametresStructure(array $filters = []): array;

    /**
     * Récupère un paramètre de structure par son ID
     *
     * @param int $id
     * @return object|null
     */
    public function getParametreStructureById(int $id): ?object;

    /**
     * Crée un nouveau paramètre de structure
     *
     * @param array $data
     * @return object
     */
    public function createParametreStructure(array $data): object;

    /**
     * Met à jour un paramètre de structure
     *
     * @param int $id
     * @param array $data
     * @return object
     */
    public function updateParametreStructure(int $id, array $data): object;

    /**
     * Supprime un paramètre de structure
     *
     * @param int $id
     * @return bool
     */
    public function deleteParametreStructure(int $id): bool;

    /**
     * Récupère les options pour les formulaires
     *
     * @return array
     */
    public function getOptions(): array;

    /**
     * Récupère la structure principale
     *
     * @return object|null
     */
    public function getStructurePrincipale(): ?object;
}

