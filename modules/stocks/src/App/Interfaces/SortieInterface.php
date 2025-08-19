<?php

namespace Asnec\Stocks\App\Interfaces;

interface SortieInterface
{
    public function getAllSorties(int $id = null);
    public function createSortie(array $data);
    public function updateSortie(array $data, int $id);
    public function getSortiesByType(string $type);
    public function getSortiesByStatut(string $statut);
    public function getSortiesByEtat(string $etat);
    public function getSortiesByEntrepotOrigine(int $entrepotId);
    public function getSortiesByTiersDestination(int $tiersId);
    public function getValidatedSorties();
    public function getBrouillonSorties();
    public function getImmediatSorties();
    public function getProgrammeSorties();
    public function filterSorties(array $filters = []);
    public function validateSortie(int $id);
    public function cancelSortie(int $id);
    public function checkStockDisponible(int $sortieId): bool;
    public function getSortiesByExpressionBesoin(int $expressionBesoinId);
    public function getSortiesByChantier(int $chantierId);
    public function getSortiesByEntrepotDestination(int $entrepotId);
    public function getSortiesByCommande(int $commandeId);
}