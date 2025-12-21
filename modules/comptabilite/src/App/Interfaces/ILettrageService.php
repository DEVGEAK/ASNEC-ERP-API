<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface ILettrageService
{
    /**
     * Effectuer un lettrage automatique pour un tiers et un compte comptable
     * 
     * @param int $tiersId ID du tiers (client ou fournisseur)
     * @param int $compteComptableId ID du compte comptable (ex: 411000 pour client, 401000 pour fournisseur)
     * @return array ['success' => bool, 'count' => int, 'lettres' => array, 'message' => string]
     */
    public function lettrerAutomatiquement(int $tiersId, int $compteComptableId): array;
}
