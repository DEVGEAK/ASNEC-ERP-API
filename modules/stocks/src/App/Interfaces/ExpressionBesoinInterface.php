<?php

namespace Asnec\Stocks\App\Interfaces;

interface ExpressionBesoinInterface
{
    public function getAllExpressionBesoins(int $id = null);
    public function createExpressionBesoin(array $data);
    public function updateExpressionBesoin(array $data, int $id);
    public function deleteExpressionBesoin(int $id);
    
    public function validerExpressionBesoin(int $id);
    public function rejeterExpressionBesoin(int $id, string $motifRejet);
    public function traiterExpressionBesoin(int $id);
    public function annulerExpressionBesoin(int $id);
    public function archiverExpressionBesoin(int $id);
    
    public function filterByStatut(string $statut);
    public function filterByEtat(string $etat);
    public function filterByStatutArchivage(string $statutArchivage);
    public function filterByPriorite(string $priorite);
    public function filterByModule(string $module);
    
    public function filterExpressionBesoins(array $filters = []);
}
