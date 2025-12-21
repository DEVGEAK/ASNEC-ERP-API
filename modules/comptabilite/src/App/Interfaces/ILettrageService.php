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
    
    /**
     * Effectuer un lettrage manuel avec sélection d'écritures
     * 
     * @param int $tiersId ID du tiers
     * @param int $compteComptableId ID du compte comptable
     * @param array $ecrituresIds Array d'IDs d'écritures à lettrer
     * @return array ['success' => bool, 'numero_lettre' => string|null, 'message' => string]
     */
    public function lettrerManuellement(int $tiersId, int $compteComptableId, array $ecrituresIds): array;
    
    /**
     * Valider un lettrage
     * 
     * @param int $lettrageId ID du lettrage
     * @return array ['success' => bool, 'message' => string]
     */
    public function valider(int $lettrageId): array;
    
    /**
     * Dévalider un lettrage (retour en brouillon)
     * 
     * @param int $lettrageId ID du lettrage
     * @return array ['success' => bool, 'message' => string]
     */
    public function devalider(int $lettrageId): array;
    
    /**
     * Délettrer (annuler un lettrage)
     * 
     * @param int $lettrageId ID du lettrage
     * @return array ['success' => bool, 'message' => string]
     */
    public function delettrer(int $lettrageId): array;
}
