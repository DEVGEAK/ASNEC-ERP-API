<?php

namespace Asnec\Stocks\App\Interfaces;

interface CommandeInterface
{
    public function getAllCommandes(int $id = null);
    public function createCommande(array $data);
    public function updateCommande(array $data, int $id);
    public function getCommandesByStatut(string $statut);
    public function getCommandesByFournisseur(int $fournisseurId);
    public function getCommandesByExpressionBesoin(int $expressionBesoinId);
    public function getCommandesEnAttente();
    public function getCommandesConfirmees();
    public function getCommandesLivrees();
    public function filterCommandes(array $filters = []);
    public function confirmCommande(int $id);
    public function livrerCommande(int $id, array $livraisons = []);
    public function annulerCommande(int $id, string $motifAnnulation);
    public function deleteCommande(int $id);
}