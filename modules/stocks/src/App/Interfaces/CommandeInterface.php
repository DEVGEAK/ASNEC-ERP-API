<?php

namespace Asnec\Stocks\App\Interfaces;

interface CommandeInterface
{
    // CRUD de base
    public function getAllCommandes();
    public function getCommandeById(int $id);
    public function createCommande(array $data);
    public function updateCommande(array $data, int $id);
    public function deleteCommande(int $id);

    // Actions sur les commandes
    public function validerCommande(int $id, string $textValidation = null);
    public function viserCommande(int $id, string $textVisa = null);
    public function rejeterCommande(int $id, array $data);
    public function traiterCommande(int $id);
    public function annulerCommande(int $id, string $textAnnulation = null);
    public function archiverCommande(int $id);

    // Filtres spécifiques
    public function filterByStatut(string $statut);
    public function filterByEtat(string $etat);
    public function filterByStatutArchivage(string $statutArchivage);
    public function filterByPriorite(string $priorite);
    public function filterByModule(string $module);

    // Filtrage général
    public function filterCommandes(array $filters = []);
    public function getCommandesWithFilters(array $filters = [], int $perPage = 20);
}
