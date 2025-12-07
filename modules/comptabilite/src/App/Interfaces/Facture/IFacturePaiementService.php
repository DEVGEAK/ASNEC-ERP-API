<?php

namespace Asnec\Comptabilite\App\Interfaces\Facture;

interface IFacturePaiementService
{
    /**
     * Enregistrer un paiement pour une facture
     * 
     * @param int $factureId ID de la facture
     * @param array $paiementData Données du paiement
     * @return mixed
     */
    public function enregistrerPaiement(int $factureId, array $paiementData);

    /**
     * Récupérer les paiements d'une facture
     * 
     * @param int $factureId ID de la facture
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPaiements(int $factureId);

    /**
     * Annuler un paiement
     * 
     * @param int $paiementId ID du paiement
     * @return bool
     */
    public function annulerPaiement(int $paiementId): bool;
}

