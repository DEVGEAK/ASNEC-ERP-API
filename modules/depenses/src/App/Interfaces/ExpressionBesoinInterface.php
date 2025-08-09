<?php

namespace Asnec\Depenses\App\Interfaces;

interface ExpressionBesoinInterface
{
    public function getAllExpressionBesoins(string $nature);
    public function createExpressionBesoin(array $data, string $nature);
    public function updateExpressionBesoin(array $data, int $id);
    public function deleteExpressionBesoin(int $id);
    public function validerExpressionBesoin(int $id);
    public function getExpressionsByWorkflowStatus();
    public function toggleArchiveExpressionBesoin(int $id);
    public function getExpressionsReject();
    public function getArchivedExpressions(array $filters = []);
}
