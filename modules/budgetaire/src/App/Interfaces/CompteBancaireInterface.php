<?php

namespace Asnec\Budgetaire\App\Interfaces;

interface CompteBancaireInterface
{
    public function getAllComptes(int $id = null);
    public function createCompte(array $data);
    public function updateCompte(array $data, int $id);
    public function syncLignesBudgetaires(int $compteId, array $lignesBudgetairesIds);
} 