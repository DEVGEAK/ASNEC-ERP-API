<?php

namespace Asnec\Comptabilite\App\Interfaces;

interface IAcompteService
{
    /**
     * Enregistrer un acompte CLIENT reçu
     * 
     * @param array $data Données de l'acompte
     * @return array ['success' => bool, 'acompte_id' => int, 'reference' => string, 'ecriture_id' => int, 'message' => string]
     */
    public function enregistrerAcompteClient(array $data): array;
    
    /**
     * Enregistrer un acompte FOURNISSEUR versé
     * 
     * @param array $data Données de l'acompte
     * @return array ['success' => bool, 'acompte_id' => int, 'reference' => string, 'ecriture_id' => int, 'message' => string]
     */
    public function enregistrerAcompteFournisseur(array $data): array;
    
    /**
     * Imputer un acompte sur une facture
     * 
     * @param int $acompteId ID du paiement (type_paiement = 'acompte')
     * @param int $factureId ID de la facture
     * @param float|null $montantAMputer Montant à imputer (null = tout le solde)
     * @return array ['success' => bool, 'montant_impute' => float, 'solde_acompte' => float, 'solde_facture' => float, 'ecriture_id' => int, 'message' => string]
     */
    public function imputerAcompte(int $acompteId, int $factureId, ?float $montantAMputer = null): array;
    
    /**
     * Annuler une imputation d'acompte
     * 
     * @param int $imputationId ID de l'imputation
     * @return array ['success' => bool, 'message' => string]
     */
    public function annulerImputation(int $imputationId): array;
    
    /**
     * Liste des acomptes disponibles pour un tiers
     * 
     * @param int $tiersId ID du tiers
     * @param string $type 'client' ou 'fournisseur'
     * @return array Liste des acomptes disponibles
     */
    public function getAcomptesDisponibles(int $tiersId, string $type = 'client'): array;
    
    /**
     * Historique des imputations d'un acompte
     *
     * @param int $acompteId ID de l'acompte
     * @return array Historique des imputations
     */
    public function getHistoriqueImputations(int $acompteId): array;

    /**
     * Enregistrer une avance ET l'imputer immédiatement sur une facture existante
     * Génère 2 écritures : D521/C419 (réception) + D419/C411 (imputation)
     *
     * @param int $factureId ID de la facture à payer
     * @param array $data [entreprise_id, montant?, date_paiement, moyen_paiement_id, notes?]
     * @return array ['success' => bool, 'acompte_id' => int, 'reference' => string, 'ecriture_acompte_id' => int, 'ecriture_imputation_id' => int, 'message' => string]
     */
    public function payerFactureParAcompte(int $factureId, array $data): array;
}
