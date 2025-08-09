<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface LigneBudgetaireInterface
{
    public function getAllLignesBudgetaires(int $id = null);
    public function createLigneBudgetaire(array $data);
    public function updateLigneBudgetaire(array $data, int $id);
    public function getValidBudgetLinesWithElements();
} 