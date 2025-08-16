<?php

namespace Asnec\Stocks\App\Interfaces;

interface EntreeInterface
{
    public function getAllEntrees(int $id = null);
    public function createEntree(array $data);
    public function updateEntree(array $data, int $id);
    public function getEntreesByType(string $type);
    public function getEntreesByStatut(string $statut);
    public function getEntreesByEntrepot(int $entrepotId);
    public function getEntreesByFournisseur(int $fournisseurId);
    public function getValidatedEntrees();
    public function getBrouillonEntrees();
    public function filterEntrees(array $filters = []);
    public function validateEntree(int $id);
    public function cancelEntree(int $id);
    public function getEntreesByCommande(int $commandeId);
}