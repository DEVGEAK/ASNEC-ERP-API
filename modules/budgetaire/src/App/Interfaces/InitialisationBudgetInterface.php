<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface InitialisationBudgetInterface
{
    public function getAllBudgets();
    public function getBudgetById($id);
    public function createBudget(array $data);
    public function updateBudget($id, array $data);
    public function deleteBudget($id);
    public function validateBudget($id);
    public function closeBudget($id);
    public function updateCompteBancaireSolde($id);
} 