<?php

namespace Asnec\Stocks\App\Interfaces;

interface ExpressionBesoinInterface
{
    public function getAllExpressionBesoins(int $id = null);
    public function createExpressionBesoin(array $data);
    public function updateExpressionBesoin(array $data, int $id);
    public function deleteExpressionBesoin(int $id);
    
    public function validerExpressionBesoin(int $id, string $textValidation = null);
    public function viserExpressionBesoin(int $id, string $textVisa = null);
    public function rejeterExpressionBesoin(int $id, string $motifRejet);
    public function traiterExpressionBesoin(int $id);
    public function annulerExpressionBesoin(int $id, string $textAnnulation = null);
    public function archiverExpressionBesoin(int $id);
    
    public function filterByStatut(string $statut);
    public function filterByEtat(string $etat);
    public function filterByStatutArchivage(string $statutArchivage);
    public function filterByPriorite(string $priorite);
    public function filterByModule(string $module);
    
    public function filterExpressionBesoins(array $filters = []);
}
