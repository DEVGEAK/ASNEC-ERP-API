<?php

namespace Asnec\Stocks\App\Interfaces;

interface ExpressionBesoinInterface
{
    public function getAllExpressionBesoins(int $id = null);
    public function createExpressionBesoin(array $data);
    public function updateExpressionBesoin(array $data, int $id);
    public function getExpressionBesoinsByStatut(string $statut);
    public function getExpressionBesoinsByPriorite(string $priorite);
    public function getExpressionBesoinsByDemandeur(int $demandeurId);
    public function getExpressionBesoinsByDepartement(int $departementId);
    public function getBrouillonExpressionBesoins();
    public function getValidatedExpressionBesoins();
    public function getApprovedExpressionBesoins();
    public function filterExpressionBesoins(array $filters = []);
    public function validateExpressionBesoin(int $id);
    public function approveExpressionBesoin(int $id, array $approvals = []);
    public function rejectExpressionBesoin(int $id, string $motifRejet);
    public function deleteExpressionBesoin(int $id);
}